<?php
require_once __DIR__ . '/../../includes/auth.php';
csrf_check();

$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    try {
        $stmt = db()->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute([':id' => $id]);
        flash('success', 'Product deleted.');
    } catch (PDOException $e) {
        flash('danger', 'Cannot delete: this product is referenced in sales or purchases.');
    }
}
redirect(base_url('pages/products/index.php'));
