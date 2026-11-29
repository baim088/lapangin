<x-error-page
    code="419"
    title="Sesi Anda Telah Berakhir"
    description="Demi keamanan, sesi halaman ini sudah kedaluwarsa. Muat ulang halaman untuk melanjutkan, atau masuk kembali ke akun Anda."
    icon="timer_off"
    tone="amber"
    :reload="true"
    reload-label="Muat Ulang Halaman"
    :primary-route="null"
    secondary-label="Masuk Kembali"
    secondary-route="login"
    secondary-icon="login"
    note="Jangan khawatir, data yang sudah tersimpan tidak hilang. Setelah masuk kembali, Anda dapat melanjutkan aktivitas seperti biasa."
/>
