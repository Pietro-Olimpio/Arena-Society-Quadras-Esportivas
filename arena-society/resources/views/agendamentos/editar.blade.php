@extends('layouts.app')

@section('title', 'Editar reserva | Arena Society')

@section('content')
<section class="card" style="max-width:820px;margin:28px auto">
    <p><a href="{{ route('painel') }}">← Voltar ao painel</a></p>
    <h1>Editar reserva</h1>
    <p>Altere os dados abaixo. O total e o estoque serão atualizados ao salvar.</p>

    <form method="post" action="{{ route('painel.agendamentos.update', $agendamento) }}">
        @csrf
        @method('put')

        <div class="form-grid">
            <label for="time_id">Time
                <select id="time_id" name="time_id" required>
                    @foreach($timesDisponiveis as $time)
                        <option value="{{ $time->id }}" @selected($agendamento->time_id === $time->id)>{{ $time->nome }} — {{ $time->categoria }}</option>
                    @endforeach
                </select>
            </label>

            <label for="quadra">Quadra
                <select id="quadra" name="quadra" required>
                    <option value="Quadra 1" @selected($agendamento->quadra === 'Quadra 1')>Quadra 1</option>
                    <option value="Quadra 2" @selected($agendamento->quadra === 'Quadra 2')>Quadra 2</option>
                </select>
            </label>

            <label for="inicio_em">Data e horário
                <input id="inicio_em" type="datetime-local" name="inicio_em" value="{{ $agendamento->inicio_em->format('Y-m-d\\TH:i') }}" required>
            </label>

            <label for="duracao_horas">Duração
                <select id="duracao_horas" name="duracao_horas" required>
                    <option value="1" @selected((int) $agendamento->duracao_horas === 1)>1 hora</option>
                    <option value="2" @selected((int) $agendamento->duracao_horas === 2)>2 horas</option>
                </select>
            </label>

            <label for="status">Status
                <select id="status" name="status" required>
                    <option value="pendente" @selected($agendamento->status === 'pendente')>Pendente</option>
                    <option value="confirmado" @selected($agendamento->status === 'confirmado')>Confirmado</option>
                    <option value="concluido" @selected($agendamento->status === 'concluido')>Concluído</option>
                </select>
            </label>

            <label for="observacoes">Observações
                <textarea id="observacoes" name="observacoes" maxlength="1000">{{ $agendamento->observacoes }}</textarea>
            </label>
        </div>

        <h2>Extras da reserva</h2>
        <div class="extras-list">
            @php($produtosParaEdicao = $produtosDisponiveis->where('categoria', '!=', 'Quadra')->merge($agendamento->produtos->where('categoria', '!=', 'Quadra'))->unique('id')->sortBy('nome'))
            @foreach($produtosParaEdicao as $produto)
                @php($itemReserva = $agendamento->produtos->firstWhere('id', $produto->id))
                <div class="extra-item">
                    <label>
                        <input class="extra-check" type="checkbox" name="itens[{{ $loop->index }}][produto_id]" value="{{ $produto->id }}" @checked($itemReserva)>
                        {{ $produto->nome }}{{ ! $produto->ativo ? ' (inativo, já reservado)' : '' }} — R$ {{ number_format($produto->preco, 2, ',', '.') }}
                    </label>
                    <input class="extra-quantidade" type="number" name="itens[{{ $loop->index }}][quantidade]" min="1" value="{{ $itemReserva?->pivot->quantidade ?? 1 }}" @disabled(! $itemReserva) aria-label="Quantidade de {{ $produto->nome }}">
                </div>
            @endforeach
        </div>

        <p><button type="submit">Salvar alterações</button> <a href="{{ route('painel') }}">Voltar sem salvar</a></p>
    </form>
</section>

<script>
    document.querySelectorAll('.extra-check').forEach((checkbox) => {
        checkbox.addEventListener('change', () => {
            checkbox.closest('.extra-item').querySelector('.extra-quantidade').disabled = !checkbox.checked;
        });
    });
</script>
@endsection
