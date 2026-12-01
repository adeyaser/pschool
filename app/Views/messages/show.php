<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var array<string, mixed> $authUser
 * @var array<string, mixed> $thread
 */
?>
<div class="narrow-col stack-lg">
  <div class="row-between">
    <div>
      <div style="font-size:0.8125rem;color:var(--neutral-600)">
        Siswa: <strong><?= esc($thread['student_name']) ?></strong> · <?= esc($thread['school_name']) ?>
      </div>
      <h1><?= esc($thread['subject']) ?></h1>
    </div>
    <a href="<?= site_url('messages') ?>" class="btn btn-sm btn-secondary">&larr; Daftar Pesan</a>
  </div>

  <section class="surface stack" style="gap:12px">
    <?php foreach ($thread['messages'] as $m): ?>
      <?php $mine = $m['sender_id'] === $authUser['id']; ?>
      <div style="align-self:<?= $mine ? 'flex-end' : 'flex-start' ?>;max-width:88%;background:<?= $mine ? 'var(--primary-50)' : 'var(--neutral-100)' ?>;border:1px solid <?= $mine ? 'var(--primary-border)' : 'var(--neutral-200)' ?>;border-radius:6px;padding:10px 12px">
        <div style="font-size:0.75rem;font-weight:700;color:var(--primary-600);margin-bottom:2px">
          <?= esc($m['sender_name']) ?> · <?= esc(role_label($m['sender_role'])) ?>
        </div>
        <div style="white-space:pre-line;font-size:0.9375rem"><?= esc($m['body']) ?></div>
        <div style="font-size:0.6875rem;color:var(--neutral-600);text-align:right;margin-top:4px"><?= esc(tgl($m['created_at'], true)) ?></div>
      </div>
    <?php endforeach; ?>
  </section>

  <?php if (can('parent', 'teacher', 'admin')): ?>
    <form method="post" action="<?= site_url('messages/' . $thread['id'] . '/reply') ?>" class="surface stack">
      <?= csrf_field() ?>
      <div class="field">
        <label for="replyBody">Balas Pesan</label>
        <textarea id="replyBody" name="body" rows="3" maxlength="3000" required class="input"></textarea>
      </div>
      <button type="submit" class="btn btn-primary">Kirim Balasan</button>
    </form>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
