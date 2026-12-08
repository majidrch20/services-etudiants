<?php

namespace Database\Factories;

use App\EtatEnvoi;
use App\Models\Demande;
use App\Models\Notification;
use App\TypeNotification;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Notification> */
class NotificationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'demande_id' => Demande::factory(),
            'type' => TypeNotification::Depot,
            'destinataire' => fake()->safeEmail(),
            'etat' => EtatEnvoi::AEnvoyer,
            'tentatives' => 0,
            'date_creation' => now(),
        ];
    }
}
