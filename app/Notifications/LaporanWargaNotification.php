<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LaporanWargaNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $tipe,
        public string $judul,
        public string $pesan,
        public ?int $idLaporan = null,
        public ?string $url = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'tipe' => $this->tipe,
            'judul' => $this->judul,
            'pesan' => $this->pesan,
            'id_laporan' => $this->idLaporan,
            'url' => $this->url,
        ];
    }
}
