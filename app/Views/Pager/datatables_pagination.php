<?php
/**
 * @var \CodeIgniter\Pager\PagerRenderer $pager
 */

$pager->setSurroundCount(2);
?>

<nav aria-label="Page navigation">
    <ul class="pagination pagination-sm m-0 justify-content-end">
        <!-- Previous Button -->
        <?php if ($pager->hasPrevious()) : ?>
            <li class="page-item">
                <a class="page-link" href="<?= $pager->getPrevious() ?>" aria-label="Previous">
                    <span aria-hidden="true">Previous</span>
                </a>
            </li>
        <?php else : ?>
            <li class="page-item disabled">
                <a class="page-link" href="#" tabindex="-1" aria-disabled="true">
                    <span aria-hidden="true">Previous</span>
                </a>
            </li>
        <?php endif ?>

        <!-- Page Numbers -->
        <?php 
        $links = $pager->links();
        $pageCount = $pager->getPageCount();
        $firstLink = $links[0] ?? null;
        $lastLink = end($links);
        
        // Find active page title
        $activePage = 1;
        foreach ($links as $link) {
            if ($link['active']) {
                $activePage = (int)$link['title'];
                break;
            }
        }
        ?>

        <?php if ($firstLink && $firstLink['title'] > 1) : ?>
            <li class="page-item">
                <a class="page-link" href="<?= $pager->getFirst() ?>">1</a>
            </li>
            <?php if ($activePage >= 5) : ?>
                <li class="page-item disabled"><span class="page-link">...</span></li>
            <?php endif ?>
        <?php endif ?>

        <?php foreach ($links as $link) : ?>
            <li class="page-item <?= $link['active'] ? 'active' : '' ?>">
                <a class="page-link" href="<?= $link['uri'] ?>">
                    <?= $link['title'] ?>
                </a>
            </li>
        <?php endforeach ?>

        <?php if ($lastLink && $lastLink['title'] < $pageCount) : ?>
            <?php if ($lastLink['title'] < $pageCount - 1) : ?>
                <li class="page-item disabled"><span class="page-link">...</span></li>
            <?php endif ?>
            <li class="page-item">
                <a class="page-link" href="<?= $pager->getLast() ?>"><?= $pageCount ?></a>
            </li>
        <?php endif ?>

        <!-- Next Button -->
        <?php if ($pager->hasNext()) : ?>
            <li class="page-item">
                <a class="page-link" href="<?= $pager->getNext() ?>" aria-label="Next">
                    <span aria-hidden="true">Next</span>
                </a>
            </li>
        <?php else : ?>
            <li class="page-item disabled">
                <a class="page-link" href="#" tabindex="-1" aria-disabled="true">
                    <span aria-hidden="true">Next</span>
                </a>
            </li>
        <?php endif ?>
    </ul>
</nav>
