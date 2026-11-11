<?php

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\Notifications\NotificationData;
use Frnkln\Support\Helpers;
use Illuminate\Database\Seeder;

class NotificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Notification::truncate();

        $users = User::all();
        $service = app(NotificationService::class);
        $adminDir = Helpers::adminPrefix();

        foreach ($users as $user) {
            $service->send(NotificationData::make(
                userId: $user->id,
                type: 'system.welcome',
                title: 'Bem-vindo ao Sistema',
                message: 'Seu painel administrativo está configurado e pronto para uso.',
                icon: 'IconSparkles',
                level: 'success',
                actionUrl: "/{$adminDir}",
                plugin: 'core',
            ));

            $service->send(NotificationData::make(
                userId: $user->id,
                type: 'system.security.alert',
                title: 'Novo Acesso ao Sistema',
                message: 'Um novo login foi realizado com sucesso a partir de um novo dispositivo.',
                icon: 'IconShieldCheck',
                level: 'info',
                actionUrl: "/{$adminDir}/account/profile",
                plugin: 'core',
                data: ['ip' => '127.0.0.1']
            ));
        }
    }
}
