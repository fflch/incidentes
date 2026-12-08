<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Único e-mail de pendências do dia (não há mais e-mail a cada atribuição)
Schedule::command('alerts:daily-summary')->dailyAt('12:00')->withoutOverlapping();
// Ordem importa (o agendador roda os comandos em sequência):
// 1) ignora pendentes que casam com as regras para ignorar (inclusive os
//    inseridos via SQL, que não passam pelo evento "creating" do model);
// 2) agrupa similares; 3) aplica as regras de atribuição.
//
// withoutOverlapping(60): impede que uma execução comece enquanto a anterior
// ainda roda (com muitos alertas um ciclo pode passar de 5 min). O valor é a
// validade da trava em minutos: se o processo morrer sem liberá-la, ela expira
// em 1h em vez das 24h padrão. Em execuções normais a trava é liberada ao fim.
Schedule::command('alerts:apply-ignore-rules')->everyFiveMinutes()->withoutOverlapping(60);
Schedule::command('alerts:group-similar --threshold=80')->everyFiveMinutes()->withoutOverlapping(60);
// Alertas inseridos via SQL não passam pelo evento "creating" do model, então
// as regras de atribuição são aplicadas aqui (depois do agrupamento, para que
// repetições já tenham herdado o responsável do principal).
Schedule::command('alerts:apply-assignment-rules')->everyFiveMinutes()->withoutOverlapping(60);
