<svg class="status-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
<?php if ($status === 'shipped') : ?>
    <path d="M3 5h11v12H3zM14 9h4l3 4v4h-7"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>
<?php elseif (in_array($status, ['delivered', 'processed'], true)) : ?>
    <path d="m5 12 4 4L19 6"/>
<?php elseif ($status === 'processing') : ?>
    <circle cx="12" cy="12" r="8"/><path d="M12 7v5l3 2"/>
<?php else : ?>
    <circle cx="12" cy="12" r="4"/>
<?php endif; ?>
</svg>
