<?php
/**
 * @var int $person_id
 */
?>

<script type="text/javascript">
    $(document).ready(function() {
        function renderBookmarks(bookmarks) {
            const list = $('#bookmarks_list');
            list.empty();

            if (!bookmarks || bookmarks.length === 0) {
                list.append(
                    $('<li/>').append(
                        $('<span/>', {
                            'class': 'text-muted',
                            'style': 'display: block; padding: 6px 14px; font-size: 12px;'
                        }).text('No bookmarks saved')
                    )
                );
            } else {
                $.each(bookmarks, function(index, bookmark) {
                    const icon = bookmark.icon ? bookmark.icon : 'glyphicon-link';
                    const $row = $('<li/>');
                    const $link = $('<a/>', {
                        'href': bookmark.url || '#',
                        'target': '_blank',
                        'class': 'bookmark-item-link'
                    });

                    $link.append($('<span/>', { 'class': 'glyphicon ' + icon }));
                    $link.append(' ');
                    $link.append($('<span/>').text(bookmark.title || bookmark.url || ''));

                    const $removeBtn = $('<button/>', {
                        'type': 'button',
                        'class': 'btn btn-link btn-xs bookmark-remove pull-right',
                        'data-id': bookmark.bookmark_id,
                        'title': 'Remove'
                    }).append($('<span/>', { 'class': 'glyphicon glyphicon-remove' }));

                    $link.append($removeBtn);
                    $row.append($link);
                    list.append($row);
                });
            }

            list.append($('<li/>', { 'class': 'divider' }));
            list.append(
                $('<li/>').append(
                    $('<a/>', {
                        'href': '#',
                        'id': 'bookmark_add',
                        'data-toggle': 'modal',
                        'data-target': '#bookmarkModal'
                    }).append($('<span/>', { 'class': 'glyphicon glyphicon-plus' }))
                      .append(' <?= esc(lang('Bookmarks.add'), 'js') ?>')
                )
            );

            $('#bookmarks_count').text((bookmarks || []).length);
        }

        function loadBookmarks() {
            $.get('<?= base_url('bookmarks') ?>', function(response) {
                renderBookmarks(response.bookmarks || []);
            }, 'json');
        }

        loadBookmarks();

        $(document).on('click', '.bookmark-remove', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const bookmarkId = $(this).data('id');
            $.post('<?= base_url('bookmarks/remove/') ?>' + bookmarkId, function() {
                loadBookmarks();
            }, 'json');
        });

        $('#bookmarkModal').on('shown.bs.modal', function() {
            $('#bookmark_title').focus();
        });

        $('#bookmark_submit').click(function() {
            const title = $('#bookmark_title').val();
            const url = $('#bookmark_url').val();
            const icon = $('#bookmark_icon').val();

            $.post('<?= base_url('bookmarks/add') ?>', {
                title: title,
                url: url,
                icon: icon
            }, function(response) {
                if (response.success) {
                    $('#bookmarkModal').modal('hide');
                    $('#bookmarkForm')[0].reset();
                    loadBookmarks();
                }
            }, 'json');
        });
    });
</script>

<div class="dropdown">
    <button class="btn btn-default btn-sm dropdown-toggle topbar-btn" type="button" data-toggle="dropdown">
        <span class="glyphicon glyphicon-bookmark"></span>
        <span class="hidden-xs"><?= lang('Bookmarks.bookmarks') ?></span>
        <span class="badge" id="bookmarks_count">0</span>
        <span class="caret"></span>
    </button>
    <ul class="dropdown-menu dropdown-menu-right" id="bookmarks_list" style="min-width: 240px;">
        <li><a href="#" id="bookmark_add" data-toggle="modal" data-target="#bookmarkModal">
            <span class="glyphicon glyphicon-plus"></span> <?= lang('Bookmarks.add') ?>
        </a></li>
    </ul>
</div>

<div class="modal fade" id="bookmarkModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title"><?= lang('Bookmarks.add') ?></h4>
            </div>
            <div class="modal-body">
                <form id="bookmarkForm">
                    <div class="form-group">
                        <label for="bookmark_title"><?= lang('Bookmarks.title') ?> *</label>
                        <input type="text" name="title" id="bookmark_title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="bookmark_url">URL *</label>
                        <input type="url" name="url" id="bookmark_url" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="bookmark_icon">Icon (glyphicon class)</label>
                        <input type="text" name="icon" id="bookmark_icon" class="form-control" placeholder="glyphicon-link">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal"><?= lang('Common.close') ?></button>
                <button type="button" class="btn btn-primary" id="bookmark_submit">
                    <span class="glyphicon glyphicon-save"></span> <?= lang('Common.save') ?>
                </button>
            </div>
        </div>
    </div>
</div>
