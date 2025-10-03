<?php
session_start();

// أنواع المنتجات
$itemTypes = ["عام", "قميص", "سترة"];

// إنشاء جلسة للمنتجات إذا لم تكن موجودة
if (!isset($_SESSION['itemsList'])) {
    $_SESSION['itemsList'] = [];
}

$updateMode = false;
$currentItem = [];
$formInputs = [];
$formErrors = [];

// التعامل مع إرسال النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formInputs['title'] = trim($_POST['title'] ?? '');
    $formInputs['details'] = trim($_POST['details'] ?? '');
    $formInputs['cost'] = trim($_POST['cost'] ?? '');
    $formInputs['type'] = $_POST['type'] ?? '';

    // التحقق من الخانات
    if ($formInputs['title'] === '') $formErrors['title'] = "اسم المنتج مطلوب";
    if ($formInputs['details'] === '') $formErrors['details'] = "الوصف مطلوب";
    if ($formInputs['cost'] === '' || !is_numeric($formInputs['cost'])) $formErrors['cost'] = "السعر مطلوب ويجب أن يكون رقم";
    if ($formInputs['type'] === '') $formErrors['type'] = "اختر النوع";

    // تحديث منتج
    if (isset($_POST['edit_item_id'])) {
        $updateMode = true;
        $editId = $_POST['edit_item_id'];
    }

    // حذف منتج
    if (isset($_POST['remove_item_id'])) {
        $removeId = $_POST['remove_item_id'];
        $_SESSION['itemsList'] = array_filter($_SESSION['itemsList'], fn($i) => $i['id'] != $removeId);
        $_SESSION['msg_success'] = "تم حذف العنصر بنجاح";
        header("Location: ".$_SERVER['PHP_SELF']);
        exit;
    }

    // إضافة أو تحديث إذا ما في أخطاء
    if (empty($formErrors)) {
        if ($updateMode) {
            foreach ($_SESSION['itemsList'] as &$itm) {
                if ($itm['id'] == $editId) {
                    $itm['title'] = $formInputs['title'];
                    $itm['details'] = $formInputs['details'];
                    $itm['cost'] = (float)$formInputs['cost'];
                    $itm['type'] = $formInputs['type'];
                    break;
                }
            }
            $_SESSION['msg_success'] = "تم تعديل العنصر بنجاح";
        } else {
            $newId = uniqid();
            $_SESSION['itemsList'][] = [
                'id' => $newId,
                'title' => $formInputs['title'],
                'details' => $formInputs['details'],
                'cost' => (float)$formInputs['cost'],
                'type' => $formInputs['type']
            ];
            $_SESSION['msg_success'] = "تمت إضافة العنصر";
        }
        header("Location: ".$_SERVER['PHP_SELF']);
        exit;
    }
}

// ألوان العلامات حسب النوع
function badgeColor($type) {
    return match($type) {
        "سترة" => "badge-dark",
        "قميص" => "badge-success",
        "عام" => "badge-info",
        default => "badge-secondary"
    };
}

// تفعيل وضع التعديل
if (isset($_GET['edit_id'])) {
    $updateMode = true;
    $targetId = $_GET['edit_id'];
    foreach ($_SESSION['itemsList'] as $itm) {
        if ($itm['id'] == $targetId) {
            $currentItem = $itm;
            $formInputs = $itm;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>نظام إدارة العناصر</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background:#f3f4f6; font-family: 'Tahoma', sans-serif; }
        .navbar { background:#16a34a; } /* أخضر غامق */
        .navbar-brand { font-weight:bold; font-size:1.5rem; color:#fff; }
        .card { border-radius:12px; box-shadow:0 3px 15px rgba(0,0,0,0.08); }
        .card-header { background:#16a34a; color:white; font-weight:600; }
        .btn-main { background:#22c55e; color:white; border:none; }
        .btn-main:hover { background:#15803d; }
        .btn-warning { background:#f59e0b; color:#1f2937; border:none; }
        .btn-secondary { background:#6b7280; color:white; border:none; }
        footer { background:#1f2937; color:#d1d5db; padding:1rem; margin-top:2rem; }
        .badge { padding:.5rem 1rem; font-size:.9rem; }
        .badge-success { background:#22c55e !important; }   /* قميص */
        .badge-dark { background:#f97316 !important; }      /* سترة */
        .badge-info { background:#8b5cf6 !important; }      /* عام */
        .badge-secondary { background:#9ca3af !important; } /* افتراضي */
    </style>
</head>
<body>

<nav class="navbar">
  <div class="container">
    <a class="navbar-brand">شركة الأقصى لإدارة المنتجات</a>
  </div>
</nav>

<div class="container my-5">

  <!-- رسائل -->
  <?php if(isset($_SESSION['msg_success'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['msg_success']; unset($_SESSION['msg_success']); ?></div>
  <?php endif; ?>

  <!-- النموذج -->
  <div class="card mb-4">
    <div class="card-header">
      <?php echo $updateMode ? "تعديل عنصر" : "إضافة عنصر جديد"; ?>
    </div>
    <div class="card-body">
      <form method="POST">
        <?php if($updateMode): ?>
          <input type="hidden" name="edit_item_id" value="<?php echo $currentItem['id']; ?>">
        <?php endif; ?>

        <div class="mb-3">
          <label>اسم العنصر</label>
          <input type="text" class="form-control <?php echo isset($formErrors['title'])?'is-invalid':''; ?>" name="title" value="<?php echo htmlspecialchars($formInputs['title'] ?? ''); ?>">
          <?php if(isset($formErrors['title'])): ?><div class="text-danger"><?php echo $formErrors['title']; ?></div><?php endif; ?>
        </div>
        <div class="mb-3">
          <label>الوصف</label>
          <textarea class="form-control <?php echo isset($formErrors['details'])?'is-invalid':''; ?>" name="details"><?php echo htmlspecialchars($formInputs['details'] ?? ''); ?></textarea>
          <?php if(isset($formErrors['details'])): ?><div class="text-danger"><?php echo $formErrors['details']; ?></div><?php endif; ?>
        </div>
        <div class="mb-3">
          <label>السعر</label>
          <input type="text" class="form-control <?php echo isset($formErrors['cost'])?'is-invalid':''; ?>" name="cost" value="<?php echo htmlspecialchars($formInputs['cost'] ?? ''); ?>">
          <?php if(isset($formErrors['cost'])): ?><div class="text-danger"><?php echo $formErrors['cost']; ?></div><?php endif; ?>
        </div>
        <div class="mb-3">
          <label>النوع</label>
          <select class="form-select <?php echo isset($formErrors['type'])?'is-invalid':''; ?>" name="type">
            <option value="">-- اختر النوع --</option>
            <?php foreach($itemTypes as $tp): ?>
              <option value="<?php echo $tp; ?>" <?php echo (($formInputs['type'] ?? '') === $tp) ? 'selected':''; ?>><?php echo $tp; ?></option>
            <?php endforeach; ?>
          </select>
          <?php if(isset($formErrors['type'])): ?><div class="text-danger"><?php echo $formErrors['type']; ?></div><?php endif; ?>
        </div>

        <button type="submit" class="btn btn-main">
          <?php echo $updateMode ? "تحديث" : "إضافة"; ?>
        </button>
        <?php if($updateMode): ?>
          <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-secondary">إلغاء</a>
        <?php endif; ?>
      </form>
    </div>
  </div>

  <!-- الجدول -->
  <div class="card">
    <div class="card-body">
      <table class="table table-hover">
        <thead class="table-light">
          <tr>
            <th>#</th>
            <th>العنوان</th>
            <th>الوصف</th>
            <th>السعر</th>
            <th>النوع</th>
            <th>التحكم</th>
          </tr>
        </thead>
        <tbody>
        <?php if(empty($_SESSION['itemsList'])): ?>
          <tr><td colspan="6" class="text-center text-muted">لا يوجد بيانات</td></tr>
        <?php else: foreach($_SESSION['itemsList'] as $itm): ?>
          <tr>
            <td><?php echo $itm['id']; ?></td>
            <td><?php echo htmlspecialchars($itm['title']); ?></td>
            <td><?php echo htmlspecialchars($itm['details']); ?></td>
            <td><?php echo number_format($itm['cost'],2); ?> $</td>
            <td><span class="badge <?php echo badgeColor($itm['type']); ?>"><?php echo $itm['type']; ?></span></td>
            <td>
              <a href="?edit_id=<?php echo $itm['id']; ?>" class="btn btn-sm btn-warning">تعديل</a>
              <form method="POST" style="display:inline">
                <input type="hidden" name="remove_item_id" value="<?php echo $itm['id']; ?>">
                <button type="submit" class="btn btn-sm btn-danger">حذف</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<footer class="text-center">
  &copy; <?php echo date("Y"); ?> @Moamen Farhan
</footer>

</body>
</html>
