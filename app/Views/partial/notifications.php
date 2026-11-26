<script type="text/javascript">
    $(document).ready(function() {
        function loadNotifications() {
            $.get('<?= base_url('notifications') ?>', function(response) {
                const notifications = response.notifications || [];
                const list = $('#notifications_list');
                list.find('li:not(:lt(2))').remove();

                if (notifications.length === 0) {
                    list.append(
                        $('<li/>').append(
                            $('<a/>', { 'href': '#', 'class': 'text-muted' })
                                .append($('<span/>', { 'class': 'glyphicon glyphicon-inbox' }))
                                .append(' No notifications')
                        )
                    );
                } else {
                    $.each(notifications, function(index, n) {
                        const icon = n.type === 'success' ? 'glyphicon-ok-circle' :
                                     n.type === 'warning' ? 'glyphicon-warning-sign' :
                                     n.type === 'danger' ? 'glyphicon-exclamation-sign' : 'glyphicon-info-sign';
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
                        $a.append($('<span/>', { 'class': 'glyphicon ' + icon })).append(' ');
                        $a.append($('<strong/>').text(n.title || '')).append('<br>');
                        $a.append($('<small/>', { 'class': 'text-muted' }).text(n.message || '')).append('<br>');
                        $a.append($('<small/>', { 'class': 'text-muted' }).text(n.created_at || ''));

                        list.append($('<li/>', { 'class': readClass }).append($a));
                    });
                }

                updateUnreadCount();
            }, 'json');
        }

        function updateUnreadCount() {
            $.get('<?= base_url('notifications/unreadCount') ?>', function(response) {
                const count = response.count || 0;
                $('#notifications_count').text(count);
                if (count > 0) {
                    $('#notifications_count').show();
                } else {
                    $('#notifications_count').hide();
                }
            }, 'json');
        }

        loadNotifications();

        // Poll for new notifications every 60 seconds
        setInterval(updateUnreadCount, 60000);

        // Mark as read on click
        $(document).on('click', '.notification-item', function() {
            const id = $(this).data('id');
            $.post('<?= base_url('notifications/markRead/') ?>' + id, function() {
                updateUnreadCount();
            }, 'json');
        });

        // Mark all as read
        $('#mark_all_read').click(function(e) {
            e.preventDefault();
            $.post('<?= base_url('notifications/markAllRead') ?>', function() {
                loadNotifications();
            }, 'json');
        });
    });
</script>

<style>
    .notification-unread { background: #f0f7ff; }
    .notification-read { opacity: 0.7; }
    .notification-item { white-space: normal; max-width: 300px; }
    #notifications_count { background: #e74c3c; }
</style>

<div class="dropdown">
    <button class="btn btn-default btn-sm dropdown-toggle topbar-btn" type="button" data-toggle="dropdown" aria-label="Notifications">
        <span class="glyphicon glyphicon-bell"></span>
        <span class="badge" id="notifications_count" style="display:none;">0</span>
    </button>
    <ul class="dropdown-menu dropdown-menu-right" id="notifications_list" style="min-width: 320px; max-height: 400px; overflow-y: auto;">
        <li>
            <a href="<?= base_url('communications/section/notifications') ?>"><span class="glyphicon glyphicon-th-list"></span> Notification Center &amp; Preferences</a>
        </li>
        <li><a href="#" id="mark_all_read"><span class="glyphicon glyphicon-ok"></span> Mark all as read</a></li>
        <li class="divider"></li>
    </ul>
</div>
