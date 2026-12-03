<?php

use Config\OSPOS;

?>

                </div>

                <div id="footer" class="print_hide">
                    <div class="aza-footer-bar">
                        <?= lang('Common.copyrights', [date('Y')]) ?> &middot;
                        <a href="https://azakaunting.com" target="_blank" rel="noopener"><?= lang('Common.website') ?></a> &middot;
                        <?= esc(config('App')->application_version) ?>
                        (<?= esc(substr(config(OSPOS::class)->commit_sha1, 0, 6)) ?>)
                    </div>
                </div>
            </div>
        </div>
    </div>
    </body>
</html>
