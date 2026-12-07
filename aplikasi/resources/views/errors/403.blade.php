@include('errors.layout', ['kode' => 403, 'judul' => 'Akses Ditolak', 'pesan' => $exception->getMessage() ?: 'Anda tidak memiliki hak akses ke halaman ini.'])
