<div class="page-header">
    <div>
        <h1><?= Icon::get('vault', ['size' => 24, 'strokeWidth' => '2', 'style' => 'color:#2563eb; vertical-align:middle; margin-left:8px;']) ?> الخزنة</h1>
        <p class="subtitle">يرجى إدخال كلمة المرور للوصول إلى الخزنة</p>
    </div>
</div>

<div class="card" style="max-width: 400px; margin: 40px auto; padding: 20px; text-align: center;">
    <h3 style="margin-bottom: 20px;">كلمة المرور المطلوبة</h3>
    <form method="POST" action="?page=safe&action=unlock">
        <div class="form-group">
            <input type="password" name="password" class="form-control" placeholder="كلمة المرور" required style="text-align: center; font-size: 18px; letter-spacing: 2px;">
        </div>
        <?php if (!empty($_GET['error'])): ?>
            <div style="color: red; margin-bottom: 15px;">كلمة المرور غير صحيحة</div>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">فتح الخزنة</button>
    </form>
</div>
