<?php
/* Error pages; show_error() in index.php has already set the status. 503 is also the maintenance page. */
$status = http_response_code();
$retry = in_array($status, [500, 503], true);

// Each drawing is a sheet that shows the problem: locked, blacked out, torn, still printing. 404 has no sheet at all.
$line = fn(int $y, int $w, string $c = 'var(--line)') => "<rect x=\"28\" y=\"$y\" width=\"$w\" height=\"6\" style=\"fill: $c\"/>";
$lines = function (int $y, int $count = 5, string $c = 'var(--line)') use ($line): string {
    $all = '';
    foreach (array_slice([120, 154, 138, 150, 96], 0, $count) as $i => $w) $all .= $line($y + $i * 14, $w, $c);
    return $all;
};
$sheet = '<rect x="1.5" y="1.5" width="207" height="294" style="fill: var(--sheet); stroke: var(--ink)" stroke-width="3"/>';
$torn = 'style="fill: var(--sheet); stroke: var(--ink)" stroke-width="3" stroke-linejoin="round"/>';
$black = '';
foreach ([[28, 40, 96], [28, 72, 154], [28, 92, 118], [28, 112, 154], [28, 132, 70], [104, 132, 78], [28, 172, 138], [28, 192, 154], [28, 212, 92], [28, 252, 126]] as [$x, $y, $w]) {
    $black .= "<rect x=\"$x\" y=\"$y\" width=\"$w\" height=\"13\" style=\"fill: var(--ink)\"/>";
}
$drawing = [
    401 => $sheet . $lines(30, 4)
        . '<path d="M84 142v-18a21 21 0 0 1 42 0v18" fill="none" style="stroke: var(--accent)" stroke-width="9"/><rect x="70" y="140" width="70" height="56" rx="8" style="fill: var(--accent)"/><circle cx="105" cy="164" r="7" style="fill: var(--sheet)"/><path d="M105 166v14" style="stroke: var(--sheet)" stroke-width="6" stroke-linecap="round"/>'
        . $lines(216),
    403 => $sheet . $black,
    500 => '<path d="M1.5 1.5H208.5V122L170 142 128 118 84 146 44 124 1.5 144Z" ' . $torn . $lines(30)
        . '<g transform="translate(4 26) rotate(5 105 220)"><path d="M1.5 144L44 124 84 146 128 118 170 142 208.5 122V295.5H1.5Z" ' . $torn . $lines(172) . $line(256, 110) . '</g>',
    503 => $sheet . $line(40, 90, 'var(--ink)') . $lines(66, 4, 'var(--ink2)') . $lines(136)
        . '<rect x="28" y="250" width="154" height="12" rx="6" style="fill: var(--sel)"/><rect x="28" y="250" width="62" height="12" rx="6" style="fill: var(--accent)"/>',
][$status] ?? null;

page_start(['title' => t("error.{$status}_title")]);
?>
<main id="main">
<section class="er<?= $drawing ? '' : ' gone' ?>">
    <div>
        <p class="hd num"><?= $status ?></p>
        <?= title('h1', 'h2', "error.{$status}_title") ?>

        <p class="lead"><?= t("error.{$status}_text") ?></p>
        <div class="btns">
<?php if ($retry): ?>
            <a class="btn" href=""><?= t('error.retry_btn') ?></a>
<?php endif ?>
            <a class="btn<?= $retry ? ' out' : '' ?>" href="<?= url() ?>"><?= t('error.home_btn') ?></a>
<?php if ($status === 404): ?>
            <a class="btn out" href="<?= url('help') ?>"><?= t('error.help_btn') ?></a>
<?php endif ?>
        </div>
    </div>
<?php if ($drawing): ?>
    <svg viewBox="<?= $status === 500 ? '-14 -8 238 342' : '-8 -8 226 313' ?>" aria-hidden="true"><?= $drawing ?></svg>
<?php endif ?>
</section>
</main>
<?php page_end();
