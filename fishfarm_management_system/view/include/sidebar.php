<div class="sidebar">
    <?php foreach($menuItems as $module => $item): ?>
        <?php if(canAccess($module)): ?>
            <a href="<?=BASE_URL?>view/<?=$item[1]?>" class="<?=($activeMenu == $module) ? 'active' : ''?>"><?=$item[0]?></a>
        <?php endif; ?>
    <?php endforeach; ?>
</div>