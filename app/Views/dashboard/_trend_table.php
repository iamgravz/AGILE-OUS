<?php
/**
 * Received, approved, rejected and approval rate for each month of the period, newest first, with a total.
 *
 * @var array{received: array<string, int>, approved: array<string, int>, rejected: array<string, int>, previousReceived: int} $trend
 */
?>
<div class="table-wrap">
    <table class="table table--compact">
        <thead><tr><th scope="col">Month</th><th scope="col" class="num">Received</th><th scope="col" class="num">Approved</th><th scope="col" class="num">Rejected</th><th scope="col" class="num">Approval rate</th></tr></thead>
        <tbody>
            <?php foreach (array_reverse(array_keys($trend['received'])) as $month) : ?>
                <?php $decided = $trend['approved'][$month] + $trend['rejected'][$month]; ?>
                <tr>
                    <th scope="row"><?= e($month) ?></th>
                    <td class="num"><?= e($trend['received'][$month]) ?></td>
                    <td class="num"><?= e($trend['approved'][$month]) ?></td>
                    <td class="num"><?= e($trend['rejected'][$month]) ?></td>
                    <td class="num"><?= $decided === 0 ? '–' : e(round($trend['approved'][$month] / $decided * 100)) . '%' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <?php $decidedAll = array_sum($trend['approved']) + array_sum($trend['rejected']); ?>
            <tr>
                <th scope="row">Total</th>
                <td class="num"><?= e(array_sum($trend['received'])) ?></td>
                <td class="num"><?= e(array_sum($trend['approved'])) ?></td>
                <td class="num"><?= e(array_sum($trend['rejected'])) ?></td>
                <td class="num"><?= $decidedAll === 0 ? '–' : e(round(array_sum($trend['approved']) / $decidedAll * 100)) . '%' ?></td>
            </tr>
        </tfoot>
    </table>
</div>
