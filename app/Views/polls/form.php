<?php use DealerVoting\App\Core\View; use DealerVoting\App\Core\Url; $e=static fn($v)=>View::escape($v); $to=static fn($p)=>Url::to($p); $isEdit=$mode==='edit'; $canEditOptions=!$isEdit || ($poll['status']==='DRAFT'); ?>
<section class="dv-page-heading"><div><div class="dv-kicker">Quản lý biểu quyết</div><h1><?= $isEdit?'Chỉnh sửa cuộc biểu quyết':'Tạo cuộc biểu quyết' ?></h1><p><?= $isEdit?'Cập nhật nội dung và lựa chọn trước khi phát hành.':'Tạo bản nháp, kiểm tra các lựa chọn rồi mở biểu quyết.' ?></p></div><a class="dv-btn dv-btn-secondary" href="<?= $to($isEdit?'/polls/'.(int)$poll['id']:'/polls') ?>">Quay lại</a></section>
<section class="dv-panel dv-form-panel">
<?php if (isset($errors['_form'])): ?><div class="dv-alert" role="alert"><?= $e($errors['_form']) ?></div><?php endif; ?>
<form method="post" action="<?= $to($isEdit?'/polls/'.(int)$poll['id'].'/edit':'/polls/create') ?>" class="dv-form">
<input type="hidden" name="_csrf_token" value="<?= $e($csrf) ?>">
<label class="dv-form-label" for="title">Tiêu đề</label><input class="dv-input" id="title" name="title" maxlength="255" required value="<?= $e($old['title']) ?>">
<label class="dv-form-label" for="description">Mô tả</label><textarea class="dv-input dv-textarea" id="description" name="description" rows="4"><?= $e($old['description']) ?></textarea>
<label class="dv-form-label" for="ends_at">Thời hạn kết thúc (giờ Việt Nam)</label><input class="dv-input" id="ends_at" name="ends_at" type="datetime-local" required value="<?= $e($old['ends_at']) ?>">
<div class="dv-form-section-head"><div><h2>Phương án lựa chọn</h2><p>Mỗi cuộc biểu quyết cần tối thiểu hai phương án.</p></div><?php if ($canEditOptions): ?><button class="dv-btn dv-btn-secondary dv-btn-sm" type="button" data-add-option>+ Thêm lựa chọn</button><?php endif; ?></div>
<div class="dv-option-editor" data-option-list><?php foreach ($old['options'] as $index=>$label): ?><div class="dv-option-input-row"><input class="dv-input" name="options[]" maxlength="255" value="<?= $e($label) ?>" placeholder="Phương án <?= $index+1 ?>" <?= $canEditOptions?'required':'' ?> <?= $canEditOptions?'':'disabled' ?>><button class="dv-btn dv-btn-ghost dv-btn-sm" type="button" data-remove-option <?= $canEditOptions?'':'disabled' ?>>Xóa</button></div><?php endforeach; ?></div>
<?php if (!$canEditOptions): ?><p class="dv-help">Cuộc biểu quyết đã mở. Các phương án được khóa để bảo toàn lựa chọn lịch sử.</p><?php endif; ?>
<button class="dv-btn dv-btn-primary" type="submit">Lưu <?= $isEdit?'thay đổi':'bản nháp' ?></button>
</form>
</section>
