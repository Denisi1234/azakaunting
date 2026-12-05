<?php

use App\Libraries\AzaIcons;
use App\Models\Notification;

$initialUnreadCount = 0;
$loggedInPersonId   = (int) session()->get('person_id');

if ($loggedInPersonId > 0) {
    try {
        $initialUnreadCount = model(Notification::class)->get_unread_count($loggedInPersonId);
    } catch (Throwable) {
        $initialUnreadCount = 0;
    }
}
?>
<script type="text/javascript">
    $(document).ready(function() {
        let notificationsLoaded = false;

        function setUnreadBadge(count) {
            const safeCount = Number(count) || 0;
            $('#notifications_count').text(safeCount);
            if (safeCount > 0) {
                $('#notifications_count').show();
            } else {
                $('#notifications_count').hide();
            }
        }

        function loadNotifications() {
            $.get('<?= base_url('notifications') ?>', function(response) {
                notificationsLoaded = true;
                const notifications = response.notifications || [];
                const list = $('#notifications_list');
                list.find('li:not(:lt(3))').remove();

                if (notifications.length === 0) {
                    list.append(
                        $('<li/>').append(
                            $('<a/>', { 'href': '#', 'class': 'text-muted' }).text('No notifications')
                        )
                    );
                } else {
                    $.each(notifications, function(index, n) {
                        const readClass = n.is_read == 1 ? 'notification-read' : 'notification-unread';
                        const rawLink = n.link ? String(n.link) : '#';
                        const link = rawLink === '#' || /^https?:\/\//i.test(rawLink) || rawLink.startsWith('/')
                            ? rawLink
                            : '<?= base_url() ?>' + rawLink;

                        const $a = $('<a/>', {
                            'href': link,
                            'class': 'notification-item',
                            'data-id': n.notification_id
                        });
                        $a.append($('<strong/>').text(n.title || '')).append('<br>');
                        $a.append($('<small/>', { 'class': 'text-muted' }).text(n.message || '')).append('<br>');
                        $a.append($('<small/>', { 'class': 'text-muted' }).text(n.created_at || ''));

                        list.append($('<li/>', { 'class': readClass }).append($a));
                    });
                }

                if (typeof response.unread_count !== 'undefined') {
                    setUnreadBadge(response.unread_count);
                }
            }, 'json');
        }

        function updateUnreadCount() {
            if (document.hidden) {
                return;
            }
            $.get('<?= base_url('notifications/unreadCount') ?>', function(response) {
                setUnreadBadge(response.count || 0);
            }, 'json');
        }

        $('#notifications_dropdown').on('show.bs.dropdown', function() {
            loadNotifications();
        });

        setInterval(updateUnreadCount, 120000);

        $(document).on('click', '.notification-item', function() {
            const id = $(this).data('id');
            $.post('<?= base_url('notifications/markRead/') ?>' + id, function() {
                updateUnreadCount();
            }, 'json');
        });

        $('#mark_all_read').click(function(e) {
            e.preventDefault();
            $.post('<?= base_url('notifications/markAllRead') ?>', function() {
                if (notificationsLoaded) {
                    loadNotifications();
                } else {
                    setUnreadBadge(0);
                }
            }, 'json');
        });
    });
</script>

<style>
    .notification-unread { background: var(--aza-accent-soft, #e6f4f5); }
    .notification-read { opacity: 0.72; }
    .notification-item { white-space: normal !important; max-width: 300px; padding: 8px 12px !important; }
    #notifications_list {
        min-width: 300px;
        max-width: calc(100vw - 24px);
        max-height: 400px;
        overflow-y: auto;
        border: 1px solid var(--aza-border, #e5e7eb);
        border-radius: 8px;
        box-shadow: var(--aza-shadow-dropdown, 0 10px 26px -6px rgba(15, 23, 42, 0.12));
        padding: 6px;
    }
    #notifications_list > li > a {
        border-radius: 5px;
        font-size: 13px;
        color: var(--aza-ink-secondary, #374151);
    }
    @media (max-width: 991px) {
        #notifications_list {
            position: fixed;
            top: var(--aza-topbar-h);
            right: 8px;
            width: min(300px, calc(100% - 16px));
            min-width: 0;
            max-height: min(400px, calc(100dvh - var(--aza-topbar-h) - 16px));
        }
    }
</style>

<div class="dropdown" id="notifications_dropdown">
    <button class="aza-util-btn dropdown-toggle" type="button" data-toggle="dropdown" aria-label="Notifications" aria-controls="notifications_list" aria-expanded="false">
        <?= AzaIcons::ui('bell', 18) ?>
        <span class="aza-util-badge" id="notifications_count"<?= $initialUnreadCount > 0 ? '' : ' style="display:none;"' ?>><?= (int) $initialUnreadCount ?></span>
    </button>
    <ul class="dropdown-menu dropdown-menu-right" id="notifications_list">
        <li>
            <a href="<?= base_url('communications/section/notifications') ?>">Notification Center &amp; Preferences</a>
        </li>
        <li><a href="#" id="mark_all_read">Mark all as read</a></li>
        <li class="divider"></li>
    </ul>
</div>
