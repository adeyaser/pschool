<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var list<array<string, mixed>> $threads
 * @var list<array<string, mixed>> $students
 * @var list<array<string, mixed>> $branches
 * @var ?string                    $branchId
 */
?>
<div class="narrow-col stack-lg">
  <div>
    <h1>Pesan Dua Arah Wali & Guru</h1>
    <p style="font-size:0.875rem;color:var(--neutral-600)">
      Diskusi pribadi terkait perkembangan, kesehatan, atau penjemputan anak tanpa tercampur grup umum.
    </p>
  </div>

  <?php if (can('parent', 'teacher', 'admin') && $students !== []): ?>
    <details class="surface">
      <summary style="cursor:pointer;font-weight:700">Mulai Percakapan Baru</summary>
      <form method="post" action="<?= site_url('messages') ?>" class="stack" style="margin-top:16px">
        <?= csrf_field() ?>
        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="msgStudent">Terkait Siswa</label>
            <select id="msgStudent" name="student_id" class="input" required>
              <?php foreach ($students as $st): ?>
                <option value="<?= esc($st['id'], 'attr') ?>"><?= esc($st['full_name']) ?> (<?= esc($st['class_name'] ?: '-') ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="msgSubject">Topik Pesan</label>
            <input id="msgSubject" type="text" name="subject" maxlength="150" required class="input">
          </div>
        </div>
        <div class="field">
          <label for="msgBody">Isi Pesan</label>
          <textarea id="msgBody" name="body" rows="3" maxlength="3000" required class="input"></textarea>
        </div>
        <button type="submit" class="btn btn-primary"><?= icon('chat', 18) ?> Kirim Pesan</button>
      </form>
    </details>
  <?php endif; ?>

  <?php if ($threads === []): ?>
    <div class="empty-state">
      <h2>Belum ada percakapan</h2>
      <p>Gunakan tombol "Mulai Percakapan Baru" di atas untuk menghubungi guru kelas atau wali siswa.</p>
    </div>
  <?php else: ?>
    <div class="surface divide-list">
      <?php foreach ($threads as $t): ?>
        <a href="<?= site_url('messages/' . $t['id']) ?>" class="row-between" style="color:inherit;text-decoration:none;<?= $t['unread'] ? 'background:var(--primary-50);padding:10px;border-radius:5px' : '' ?>">
          <div style="min-width:0;flex:1 1 210px">
            <div class="row" style="gap:8px">
              <strong style="font-size:1rem"><?= esc($t['subject']) ?></strong>
              <?php if ($t['unread']): ?>
                <span class="chip chip--primary">Baru</span>
              <?php endif; ?>
            </div>
            <div style="font-size:0.8125rem;color:var(--primary-600);font-weight:600">
              Siswa: <?= esc($t['student_name']) ?> · <?= esc($t['school_code']) ?>
            </div>
            <div style="font-size:0.875rem;color:var(--neutral-600);overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
              <?= esc((string) ($t['last_sender'] ?? '')) ?>: <?= esc((string) ($t['last_body'] ?? '')) ?>
            </div>
          </div>
          <span style="font-size:0.75rem;color:var(--neutral-600);white-space:nowrap"><?= esc(relative_time($t['last_message_at'])) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
