<x-error-page
    code="500"
    title="Terjadi Kesalahan pada Server"
    description="Maaf, ada kendala teknis saat memproses permintaan Anda. Tim kami sudah menerima laporan dan sedang menanganinya."
    icon="report"
    tone="red"
    :reload="true"
    reload-label="Coba Lagi"
    primary-label="Kembali ke Beranda"
    primary-route="beranda"
    primary-icon="home"
    note="Jika masalah terus berulang, silakan hubungi tim dukungan LapangIn melalui halaman Kontak."
/>
