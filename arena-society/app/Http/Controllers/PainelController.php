<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\AgendamentoController;
use App\Http\Requests\SalvarAgendamentoRequest;
use App\Http\Requests\SalvarProdutoRequest;
use App\Http\Requests\SalvarTimeRequest;
use App\Models\Agendamento;
use App\Models\Produto;
use App\Models\Time;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PainelController extends Controller
{
    public function cadastrarTime(SalvarTimeRequest $request)
    {
        Time::create($request->validated());

        return back()->with('success', 'Time cadastrado.');
    }

    public function atualizarTime(SalvarTimeRequest $request, Time $time)
    {
        $time->update($request->validated());

        return back()->with('success', 'Time atualizado.');
    }

    public function excluirTime(Time $time)
    {
        $time->delete();

        return back()->with('success', 'Time removido.');
    }

    public function cadastrarProduto(SalvarProdutoRequest $request)
    {
        Produto::create($request->validated());

        return back()->with('success', 'Item cadastrado.');
    }

    public function atualizarProduto(SalvarProdutoRequest $request, Produto $produto)
    {
        $produto->update($request->validated());

        return back()->with('success', 'Item atualizado.');
    }

    public function excluirProduto(Produto $produto)
    {
        $foiDesativado = DB::transaction(function () use ($produto): bool {
            $item = Produto::query()->lockForUpdate()->findOrFail($produto->id);

            if ($item->agendamentos()->exists()) {
                $item->update(['ativo' => false]);

                return true;
            }

            $item->delete();

            return false;
        });

        if ($foiDesativado) {
            return back()->with('success', 'O item já está associado a reservas e foi desativado para preservar o histórico.');
        }

        return back()->with('success', 'Item removido.');
    }

    public function cadastrarAgendamento(SalvarAgendamentoRequest $request)
    {
        app(AgendamentoController::class)->store($request);

        return redirect()->route('painel')->with('success', 'Agendamento criado e total calculado.');
    }

    public function editarAgendamento(Agendamento $agendamento): View
    {
        $agendamento->load('produtos');
        $timesDisponiveis = Time::orderBy('nome')->get();
        $produtosDisponiveis = Produto::query()->where('ativo', true)->orderBy('nome')->get();

        return view('agendamentos.editar', compact('agendamento', 'timesDisponiveis', 'produtosDisponiveis'));
    }

    public function atualizarAgendamento(SalvarAgendamentoRequest $request, Agendamento $agendamento): RedirectResponse
    {
        $data = array_merge(
            $request->validated(),
            $request->validate(['status' => ['required', 'in:pendente,confirmado,concluido']]),
        );
        $duracaoHoras = (int) $data['duracao_horas'];

        DB::transaction(function () use ($agendamento, $data, $duracaoHoras): void {
            if (DB::getDriverName() === 'pgsql') {
                DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', [$data['quadra']]);
            }

            $reserva = Agendamento::query()->lockForUpdate()->findOrFail($agendamento->id);

            if ($reserva->status === 'cancelado') {
                throw ValidationException::withMessages(['status' => 'Uma reserva cancelada não pode ser editada.']);
            }

            $inicio = Carbon::parse($data['inicio_em']);
            $fim = $inicio->copy()->addHours($duracaoHoras);
            $reservasConflitantes = Agendamento::query()
                ->where('id', '!=', $reserva->id)
                ->where('quadra', $data['quadra'])
                ->whereIn('status', ['pendente', 'confirmado'])
                ->where('inicio_em', '>=', $inicio->copy()->subHours(2))
                ->where('inicio_em', '<', $fim)
                ->lockForUpdate()
                ->get();

            foreach ($reservasConflitantes as $reservaConflitante) {
                $fimConflitante = $reservaConflitante->inicio_em->copy()->addHours((int) $reservaConflitante->duracao_horas);

                if ($inicio->lt($fimConflitante) && $fim->gt($reservaConflitante->inicio_em)) {
                    throw ValidationException::withMessages(['inicio_em' => 'A quadra já está reservada nesse intervalo.']);
                }
            }

            $reserva->load('produtos');
            $idsAnteriores = $reserva->produtos->modelKeys();
            $produtoLocacaoId = Produto::query()
                ->where('ativo', true)
                ->where('categoria', 'Quadra')
                ->where('tipo', 'servico')
                ->value('id');

            if ($produtoLocacaoId === null) {
                throw ValidationException::withMessages(['quadra' => 'A locação de quadra não está cadastrada no catálogo.']);
            }

            $idsNovos = collect($data['itens'] ?? [])->pluck('produto_id');
            $idsProdutos = $reserva->produtos->modelKeys();
            $idsProdutos = array_values(array_unique([...$idsProdutos, ...$idsNovos->all(), $produtoLocacaoId]));
            sort($idsProdutos);

            $produtosBloqueados = Produto::query()
                ->whereIn('id', $idsProdutos)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $produtoLocacao = $produtosBloqueados->get($produtoLocacaoId);

            if (! $produtoLocacao || ! $produtoLocacao->ativo) {
                throw ValidationException::withMessages(['quadra' => 'A locação de quadra não está disponível no catálogo.']);
            }

            foreach ($reserva->produtos as $produtoAnterior) {
                if ($produtoAnterior->tipo === 'produto') {
                    $produtosBloqueados->get($produtoAnterior->id)?->increment('estoque', (int) $produtoAnterior->pivot->quantidade);
                }
            }

            $itens = [
                $produtoLocacao->id => ['quantidade' => $duracaoHoras, 'preco_unitario' => $produtoLocacao->preco],
            ];
            $total = (float) $produtoLocacao->preco * $duracaoHoras;

            foreach ($data['itens'] ?? [] as $item) {
                $produto = $produtosBloqueados->get((int) $item['produto_id']);
                $quantidade = (int) $item['quantidade'];

                if (! $produto || (! $produto->ativo && ! in_array($produto->id, $idsAnteriores, true))) {
                    throw ValidationException::withMessages(['itens' => 'Um dos itens selecionados não está mais disponível.']);
                }

                if ($produto->id === $produtoLocacao->id) {
                    throw ValidationException::withMessages(['itens' => 'A locação da quadra já é incluída automaticamente.']);
                }

                if ($produto->tipo === 'produto' && $produto->estoque < $quantidade) {
                    throw ValidationException::withMessages(['itens' => 'Estoque insuficiente para '.$produto->nome.'.']);
                }

                $itens[$produto->id] = ['quantidade' => $quantidade, 'preco_unitario' => $produto->preco];
                $total += (float) $produto->preco * $quantidade;

                if ($produto->tipo === 'produto') {
                    $produto->decrement('estoque', $quantidade);
                }
            }

            $reserva->update([
                'time_id' => $data['time_id'],
                'quadra' => $data['quadra'],
                'inicio_em' => $inicio,
                'duracao_horas' => $duracaoHoras,
                'status' => $data['status'],
                'observacoes' => $data['observacoes'] ?? null,
                'total' => round($total, 2),
            ]);
            $reserva->produtos()->sync($itens);
        });

        return redirect()->route('painel')->with('success', 'Reserva atualizada e estoque recalculado.');
    }

    public function atualizarStatusAgendamento(Request $request, Agendamento $agendamento)
    {
        $data = $request->validate(['status' => ['required', 'in:pendente,confirmado,concluido,cancelado']]);
        if ($data['status'] === 'cancelado' && $agendamento->status !== 'cancelado') {
            foreach ($agendamento->produtos as $produto) {
                if ($produto->tipo === 'produto') {
                    $produto->increment('estoque', $produto->pivot->quantidade);
                }
            }
        }
        $agendamento->update($data);

        return back()->with('success', 'Status da reserva atualizado.');
    }

    public function excluirAgendamento(Agendamento $agendamento): RedirectResponse
    {
        DB::transaction(function () use ($agendamento): void {
            $reserva = Agendamento::query()->lockForUpdate()->findOrFail($agendamento->id);
            $reserva->load('produtos');

            if ($reserva->status !== 'cancelado') {
                foreach ($reserva->produtos as $produto) {
                    if ($produto->tipo === 'produto') {
                        $produto->increment('estoque', $produto->pivot->quantidade);
                    }
                }
            }

            $reserva->delete();
        });

        return redirect()->route('painel')->with('success', 'Reserva cancelada e removida. O estoque foi atualizado.');
    }

    public function index(Request $request)
    {
        $times = Time::withCount('agendamentos')->when($request->busca, fn ($q, $s) => $q->where('nome', 'ilike', '%'.$s.'%')->orWhere('telefone', 'ilike', '%'.$s.'%'))->orderBy('nome')->paginate(8, ['*'], 'times');
        $ordem = $request->ordenar === 'preco_desc' ? 'desc' : 'asc';
        $colunaOrdenacao = str_starts_with($request->ordenar ?? '', 'preco') ? 'preco' : 'nome';
        $produtos = Produto::query()->withCount('agendamentos')->when($request->tipo, fn ($q, $t) => $q->where('tipo', $t))->when($request->categoria, fn ($q, $c) => $q->where('categoria', $c))->orderBy($colunaOrdenacao, $ordem)->paginate(8, ['*'], 'produtos');
        $agendamentos = Agendamento::with(['time', 'produtos'])->latest('inicio_em')->limit(10)->get();
        $timesDisponiveis = Time::orderBy('nome')->get();
        $produtosDisponiveis = Produto::where('ativo', true)->orderBy('nome')->get();
        $categoriasTimes = Time::query()->whereNotNull('categoria')->distinct()->orderBy('categoria')->pluck('categoria');
        $categoriasProdutos = Produto::query()->whereNotNull('categoria')->distinct()->orderBy('categoria')->pluck('categoria');

        return view('painel', compact('times', 'produtos', 'agendamentos', 'timesDisponiveis', 'produtosDisponiveis', 'categoriasTimes', 'categoriasProdutos'));
    }
}
