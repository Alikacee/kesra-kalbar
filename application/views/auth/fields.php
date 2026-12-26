<form action="<?=site_url('auth/proses')?>" method="post" class="loginform stack">
<h1 id="login-title">Masuk petugas</h1>
<p>Gunakan akun Biro Kesra untuk mengelola proposal.</p>
<?php if ($error = $this->session->flashdata('error')): ?><p class="notice error" role="alert"><?=esc_k($error)?></p><?php endif ?>
<label>Nama pengguna<input autocomplete="username" name="username" placeholder="Masukkan nama pengguna" required></label>
<label>Kata sandi<span class="password"><input type="password" name="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required><button class="iconbtn" type="button" aria-label="Tampilkan kata sandi" aria-pressed="false" id="showPass"><?=ikon('eye').ikon('eye-off')?></button></span></label>
<button class="btn"><?=ikon('log-in')?> Masuk</button>
<a href="<?=site_url('landing')?>"><?=ikon('arrow-left')?> Kembali ke persyaratan hibah</a>
</form>
