<?php
use App\Service\PageContext;
$context = PageContext::suffix($this->getRequest()->getQueryParams());
?>
<?php $this->assign('title', 'Enquiry details'); ?>
<?php $this->start('css'); ?><style>.message-column{display:grid;gap:20px}.follow-up-panel h2{margin-bottom:8px}.follow-up-panel>p{color:var(--muted);margin-bottom:20px}.follow-up-list{display:grid;gap:14px;margin:0;padding:0;list-style:none}.follow-up-list li{display:flex;gap:12px;align-items:flex-start}.follow-up-list span{display:inline-flex;width:28px;height:28px;flex:0 0 28px;align-items:center;justify-content:center;border-radius:50%;background:var(--sage-light);color:#285e44;font-weight:800}.follow-up-list strong,.follow-up-list small{display:block}.follow-up-list small{color:var(--muted);line-height:1.45}.activity-note{margin-top:20px;padding-top:16px;border-top:1px solid var(--line);color:var(--muted);font-size:.9375rem}</style><?php $this->end(); ?>
<section class="admin-heading"><div class="container"><?= $this->Html->link('← Back to enquiries', '/admin/enquiries' . $context) ?><h1>Enquiry details</h1></div></section>
<section class="section"><div class="container detail-grid">
    <div class="message-column">
        <article class="panel"><div class="detail-title"><div><span class="eyebrow">Message preview</span><h2><?= h($enquiry->subject) ?></h2></div><?= $this->element('status_badge', ['status' => $enquiry->status]) ?></div><?= $this->element('expandable_text', ['text' => $enquiry->message]) ?></article>
        <article class="panel follow-up-panel"><span class="eyebrow">Case overview</span><h2>Follow-up checklist</h2><p>Use these steps to keep the enquiry moving and ensure the visitor receives a timely response.</p><ol class="follow-up-list"><li><span>1</span><div><strong>Review the request</strong><small>Confirm the enquiry details and identify the information needed.</small></div></li><li><span>2</span><div><strong>Contact the sender</strong><small>Reply using the email address shown in the sender panel.</small></div></li><li><span>3</span><div><strong>Update the status</strong><small><?= $enquiry->status === 'processed' ? 'This enquiry has already been marked as processed.' : 'Mark the enquiry as processed once follow-up is complete.' ?></small></div></li></ol><div class="activity-note">Received <?= h($this->AustralianDate->format($enquiry->submitted_at)) ?> · Status: <?= h(ucfirst($enquiry->status)) ?></div></article>
    </div>
    <aside class="panel"><h2>Sender</h2><dl><dt>Full name</dt><dd><?= h($enquiry->full_name) ?></dd><dt>Email</dt><dd><a href="mailto:<?= h($enquiry->email) ?>"><?= h($enquiry->email) ?></a></dd><dt>Submitted</dt><dd><?= h($this->AustralianDate->format($enquiry->submitted_at)) ?></dd><?php if ($enquiry->processed_at) :
        ?><dt>Processed</dt><dd><?= h($this->AustralianDate->format($enquiry->processed_at)) ?></dd><?php
                                                                  endif; ?></dl><div class="stack"><?php if ($enquiry->status !== 'processed') :
    ?><?= $this->Form->postLink('Mark as processed', '/admin/enquiries/' . $enquiry->id . '/process' . $context, ['class' => 'button']) ?><?php
                                                                  endif; ?><?= $this->Form->postLink('Delete enquiry', '/admin/enquiries/' . $enquiry->id . '/delete' . $context, ['class' => 'button danger', 'confirm' => 'Delete this enquiry? This cannot be undone.']) ?></div></aside>
</div></section>
