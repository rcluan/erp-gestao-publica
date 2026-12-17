<?php

namespace Modules\Frota\Support;

/** Tabelas de domínio da frota. */
class Frota
{
    public const TIPOS_VEICULO = [
        'automovel' => 'Automóvel', 'utilitario' => 'Caminhonete / utilitário', 'van' => 'Van / Kombi',
        'microonibus' => 'Micro-ônibus', 'onibus' => 'Ônibus', 'ambulancia' => 'Ambulância',
        'caminhao' => 'Caminhão', 'motocicleta' => 'Motocicleta', 'maquina' => 'Máquina pesada',
        'bicicleta' => 'Bicicleta', 'tracao_animal' => 'Tração animal', 'embarcacao' => 'Embarcação', 'outro' => 'Outro',
    ];

    public const PROPRIEDADES = [
        'proprio' => 'Próprio', 'locado' => 'Locado', 'terceirizado' => 'Serviço terceirizado (com condutor)', 'cedido' => 'Cedido / convênio',
    ];

    public const VINCULOS_MOTORISTA = ['servidor' => 'Servidor', 'terceirizado' => 'Terceirizado'];

    public const CATEGORIAS_CNH = ['A', 'B', 'C', 'D', 'E', 'AB', 'AC', 'AD', 'AE'];

    public const TURNOS = ['matutino' => 'Matutino', 'vespertino' => 'Vespertino', 'noturno' => 'Noturno', 'integral' => 'Integral'];

    public const DIAS_SEMANA = [1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 7 => 'Dom'];

    public const SITUACOES_VIAGEM = ['agendada' => 'Agendada', 'realizada' => 'Realizada', 'cancelada' => 'Cancelada'];
}
