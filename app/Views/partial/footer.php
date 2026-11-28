<?php

use Config\OSPOS;

?>

                </div>

                <div id="footer">
                    <div class="jumbotron push-spaces">
                        <strong>
                            <?= lang('Common.copyrights', [date('Y')]) ?> ·
                            <a href="https://azakaunting.com" target="_blank"><?= lang('Common.website') ?></a> ·
                            <?= esc(config('App')->application_version) ?> -
                            <a target="_blank" href="https://github.com/Denisi1234/azakaunting/commit/<?= esc(config(OSPOS::class)->commit_sha1) ?>">
                                <?= esc(substr(config(OSPOS::class)->commit_sha1, 0, 6)); ?>
                            </a>
                        </strong>.
                    </div>
                </div>
            </div>
        </div>
    </div>
    </body>
</html>
