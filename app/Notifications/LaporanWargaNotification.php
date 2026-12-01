<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LaporanWargaNotification extends Notification
{
    use Queueable;

    public $tipe;

    public $judul;

    public $pesan;

    public $idLaporan;

    public $url;

    /**
     * Create a new notification instance.
     */
    public function __construct(string $tipe, string $judul, string $pesan, int $idLaporan, string $url)
    {
        $this->tipe = $tipe;       // 'laporan_diterima', 'laporan_ditolak', 'progres_update', 'laporan_selesai'
        $this->judul = $judul;
        $this->pesan = $pesan;
        $this->idLaporan = $idLaporan;
        $this->url = $url;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'tipe' => $this->tipe,
            'judul' => str_replace('#', '', $this->judul),
            'pesan' => str_replace('#', '', $this->pesan),
            'id_laporan' => $this->idLaporan,
            'url' => $this->url,
            'waktu' => now()->toISOString(),
        ];
    }
}
