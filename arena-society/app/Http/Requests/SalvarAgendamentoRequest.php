<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SalvarAgendamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $inicioEmRules = ['required', 'date'];

        if ($this->isMethod('post')) {
            $inicioEmRules[] = 'after_or_equal:now';
        }

        return ['time_id' => 'required|exists:times,id', 'quadra' => 'required|string|max:60', 'inicio_em' => $inicioEmRules, 'duracao_horas' => 'required|integer|in:1,2', 'itens' => 'nullable|array', 'itens.*.produto_id' => 'required|integer|distinct|exists:produtos,id', 'itens.*.quantidade' => 'required|integer|min:1|max:100', 'observacoes' => 'nullable|string|max:1000'];
    }

    public function messages(): array
    {
        return ['after_or_equal' => 'Não é possível reservar em data passada.', 'duracao_horas.in' => 'A reserva deve durar 1 ou 2 horas.'];
    }
}
