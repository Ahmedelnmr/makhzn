<?php
/**
 * Sale Service - Business Logic Layer
 */

class SaleService {
    private $saleRepo;
    private $productRepo;
    private $stockMovementRepo;

    public function __construct() {
        $this->saleRepo = new SaleRepository();
        $this->productRepo = new ProductRepository();
        $this->stockMovementRepo = new StockMovementRepository();
    }

    /**
     * Void Sale (Cancel)
     * - Restore Stock
     * - Deduct Money from Safe
     * - Update Status to 'voided'
     */
    public function voidSale($id, $reason = 'Manual Void') {
        $sale = $this->saleRepo->findById($id);
        if (!$sale) {
            return ['success' => false, 'message' => 'البيع غير موجود'];
        }

        if ($sale['status'] === 'voided') {
            return ['success' => false, 'message' => 'الفاتورة ملغاة بالفعل'];
        }

        $db = Database::getInstance();
        
        try {
            $db->beginTransaction();

            // 1. Restore Stock
            if (!empty($sale['items'])) {
                foreach ($sale['items'] as $item) {
                     if (!empty($item['product_id'])) {
                         $qtyToRestore = $item['quantity'];

                         // Fetch EXACT quantity deducted from stock_movements to handle pieces/packs correctly
                         $stmt = $db->getConnection()->prepare("SELECT quantity FROM stock_movements WHERE reference_type = 'sale' AND reference_id = ? AND product_id = ?");
                         $stmt->execute([$id, $item['product_id']]);
                         $movement = $stmt->fetch();
                         if ($movement) {
                             $qtyToRestore = abs($movement['quantity']); // it was stored as negative for sales
                         }

                         $this->productRepo->updateStock($item['product_id'], $qtyToRestore);
                         
                         $this->stockMovementRepo->create([
                             'product_id' => $item['product_id'],
                             'type' => 'adjustment',
                             'quantity' => $qtyToRestore,
                             'reference_type' => 'sale_void',
                             'reference_id' => $id,
                             'notes' => "إلغاء فاتورة #{$sale['sale_number']} - $reason" 
                         ]);
                     }
                }
            }

            // 2. Revert Safe Transaction (Refund — not personal withdrawal)
            // Only if it was paid
            $refundAmount = isset($sale['paid_amount']) && $sale['paid_amount'] !== null ? floatval($sale['paid_amount']) : floatval($sale['total']);
            if ($refundAmount > 0) {
                 $stmt = $db->getConnection()->prepare("INSERT INTO safe_transactions (type, amount, date, description) VALUES (?, ?, ?, ?)");
                 $stmt->execute([
                     'refund', 
                     $refundAmount, 
                     date('Y-m-d'), 
                     "إلغاء فاتورة مبيعات #{$sale['sale_number']}"
                 ]);
            }

            // 3. Update Status
            $this->saleRepo->updateStatus($id, 'voided');

            $db->commit();
            return ['success' => true];

        } catch (Exception $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Create Return (Murtaga3)
     */
    public function createReturn($originalSaleId, $items) {
        $originalSale = $this->saleRepo->findById($originalSaleId);
        if (!$originalSale) return ['success' => false, 'message' => 'الفاتورة الأصلية غير موجودة'];

        $db = Database::getInstance();

        // Calculate Return Total
        $returnTotal = 0;
        foreach ($items as $item) {
            $returnTotal += ($item['quantity'] * $item['price']);
        }

        try {
            $db->beginTransaction();

            // 1. Create Return Sale Record
            $saleData = [
                'subtotal' => -$returnTotal,
                'discount' => 0,
                'total' => -$returnTotal,
                'payment_method' => 'cash',
                'notes' => "مرتجع من فاتورة #{$originalSale['sale_number']}",
                'type' => 'return',
                'status' => 'completed',
                'parent_sale_id' => $originalSaleId
            ];
            
            // Format items for Repository
            $formattedItems = [];
            foreach ($items as $item) {
                $formattedItems[] = [
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'quantity' => -$item['quantity'], // Negative quantity for display in receipt
                    'unit_type' => 'قطعة',
                    'price' => $item['price'],
                    'subtotal' => -($item['quantity'] * $item['price'])
                ];
            }

            $returnId = $this->saleRepo->create($saleData, $formattedItems);

            // 2. Update Stock (Increase) — use actual_quantity for pack conversion
            foreach ($items as $item) {
                if (!empty($item['product_id'])) {
                    // Use actual_quantity if sent from frontend (pack-converted), else raw quantity
                    $qtyToReturn = isset($item['actual_quantity']) ? $item['actual_quantity'] : $item['quantity'];
                    
                    // Return items to stock
                    $this->productRepo->updateStock($item['product_id'], $qtyToReturn);
                    
                    $this->stockMovementRepo->create([
                        'product_id' => $item['product_id'],
                        'type' => 'adjustment',
                        'quantity' => $qtyToReturn,
                        'reference_type' => 'sale_return',
                        'reference_id' => $returnId,
                        'notes' => "مرتجع مبيعات #{$returnId}"
                    ]);
                }
            }

            // 3. Revert Safe (Withdrawal) — only if original sale was actually paid
            $originalPaid = floatval($originalSale['paid_amount'] ?? 0);
            if ($returnTotal > 0 && $originalPaid > 0) {
                // How much can we withdraw? At most what was paid for returned items
                $refundForReturn = min($returnTotal, $originalPaid);
                $stmt = $db->getConnection()->prepare("INSERT INTO safe_transactions (type, amount, date, description) VALUES (?, ?, ?, ?)");
                $stmt->execute([
                    'refund', 
                    $refundForReturn, 
                    date('Y-m-d'), 
                    "مرتجع مبيعات فاتورة #{$returnId}"
                ]);
            }

            $db->commit();
            return ['success' => true, 'id' => $returnId];

        } catch (Exception $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function findById($id) {
        return $this->saleRepo->findById($id);
    }

    public function getAll($dateFrom = '', $dateTo = '') {
        return $this->saleRepo->getAll($dateFrom, $dateTo);
    }

    public function getTodaySummary() {
        return $this->saleRepo->getTodaySummary();
    }

    public function getSalesTotals($dateFrom, $dateTo) {
        return $this->saleRepo->getSalesTotals($dateFrom, $dateTo);
    }

    /**
     * Delete Sale (Physical Delete with Stock Restoration)
     */
    public function deleteSale($id, $reason = '') {
        $sale = $this->saleRepo->findById($id);
        if (!$sale) {
            return ['success' => false, 'message' => 'البيع غير موجود'];
        }

        $db = Database::getInstance();
        
        try {
            $db->beginTransaction();

            // 1. Restore Stock
            if (!empty($sale['items'])) {
                foreach ($sale['items'] as $item) {
                     if (!empty($item['product_id'])) {
                         $qtyToRestore = $item['quantity'];

                         // Fetch EXACT quantity deducted from stock_movements to handle pieces/packs correctly
                         $stmt = $db->getConnection()->prepare("SELECT quantity FROM stock_movements WHERE reference_type = 'sale' AND reference_id = ? AND product_id = ?");
                         $stmt->execute([$id, $item['product_id']]);
                         $movement = $stmt->fetch();
                         if ($movement) {
                             $qtyToRestore = abs($movement['quantity']); // it was stored as negative for sales
                         }

                         $this->productRepo->updateStock($item['product_id'], $qtyToRestore);
                         
                         $this->stockMovementRepo->create([
                             'product_id' => $item['product_id'],
                             'type' => 'adjustment',
                             'quantity' => $qtyToRestore,
                             'reference_type' => 'sale_delete',
                             'reference_id' => $id,
                             'notes' => "حذف فاتورة #{$sale['sale_number']}" 
                         ]);
                     }
                }
            }

            // 2. Reverse Safe Transaction (Withdrawal)
            $refundAmount = isset($sale['paid_amount']) && $sale['paid_amount'] !== null ? floatval($sale['paid_amount']) : floatval($sale['total']);
            if ($refundAmount > 0) {
                 $stmt = $db->getConnection()->prepare("INSERT INTO safe_transactions (type, amount, date, description) VALUES (?, ?, ?, ?)");
                 $stmt->execute([
                     'refund', 
                     $refundAmount, 
                     date('Y-m-d'), 
                     "حذف فاتورة مبيعات #{$sale['sale_number']}"
                 ]);
            }

            // 3. Delete Record
            $this->saleRepo->delete($id);

            $db->commit();
            return ['success' => true];

        } catch (Exception $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Update Sale (Full Logic)
     */
    public function updateSale($id, $newItems, $total, $discount, $reason) {
        $sale = $this->saleRepo->findById($id);
        if (!$sale) return ['success' => false, 'message' => 'Not Found'];

        $db = Database::getInstance();
        try {
            $db->beginTransaction();

            // 1. Restore OLD Stock
            if (!empty($sale['items'])) {
                foreach ($sale['items'] as $item) {
                     if (!empty($item['product_id'])) {
                         $qtyToRestore = $item['quantity'];

                         // Fetch EXACT quantity deducted from stock_movements to handle pieces/packs correctly
                         $stmt = $db->getConnection()->prepare("SELECT quantity FROM stock_movements WHERE reference_type = 'sale' AND reference_id = ? AND product_id = ?");
                         $stmt->execute([$id, $item['product_id']]);
                         $movement = $stmt->fetch();
                         if ($movement) {
                             $qtyToRestore = abs($movement['quantity']); // it was stored as negative for sales
                         }

                         $this->productRepo->updateStock($item['product_id'], $qtyToRestore);
                     }
                }
            }

            // 2. Financial Adjustment (Reverse Old — tagged as refund, not personal withdrawal)
            $oldPaid = isset($sale['paid_amount']) && $sale['paid_amount'] !== null ? floatval($sale['paid_amount']) : floatval($sale['total']);
            if ($oldPaid > 0) {
                 $stmt = $db->getConnection()->prepare("INSERT INTO safe_transactions (type, amount, date, description) VALUES (?, ?, ?, ?)");
                 $stmt->execute(['refund', $oldPaid, date('Y-m-d'), "تعديل فاتورة #{$sale['sale_number']} (عكس القديم)"]);
            }

            // 3. Delete Old Items
            $this->saleRepo->deleteItems($id);

            // 4. Insert New Items & Deduct New Stock
            foreach ($newItems as $item) {
                 // Add Item
                 $this->saleRepo->addItem($id, [
                     'product_id' => $item['product_id'] ?? null,
                     'product_name' => $item['product_name'] ?? $item['name'] ?? null,
                     'quantity' => $item['quantity'],
                     'unit_type' => $item['unit_type'] ?? 'قطعة',
                     'price' => $item['price'],
                     'sale_mode' => $item['sale_mode'] ?? 'unit',
                     'subtotal' => ($item['quantity'] * $item['price'])
                 ]);

                 // Deduct Stock — use actual_quantity for pack conversion
                 if (!empty($item['product_id'])) {
                     $qtyToDeduct = isset($item['actual_quantity']) ? $item['actual_quantity'] : $item['quantity'];
                     $this->productRepo->updateStock($item['product_id'], -$qtyToDeduct);
                     
                     // Log Movement
                     $this->stockMovementRepo->create([
                        'product_id' => $item['product_id'],
                        'type' => 'sale',
                        'quantity' => -$qtyToDeduct,
                        'reference_type' => 'sale_update',
                        'reference_id' => $id,
                        'notes' => "تعديل فاتورة"
                     ]);
                 }
            }

            // 5. Update Sale Totals
            // Ensure total logic matches (subtotal - discount)
            // But we accept passed total
            $this->saleRepo->updateTotals($id, $total, $discount, $reason);

            // 6. Financial Adjustment (Add New)
            $newPaid = min($oldPaid, $total);
            if ($newPaid > 0) {
                 $stmt = $db->getConnection()->prepare("INSERT INTO safe_transactions (type, amount, date, description) VALUES (?, ?, ?, ?)");
                 $stmt->execute(['sale', $newPaid, date('Y-m-d'), "تعديل فاتورة #{$sale['sale_number']} (إضافة الجديد)"]);
            }
            
            // Sync paid_amount in case total became less than oldPaid
            $stmt = $db->getConnection()->prepare("UPDATE sales SET paid_amount = ? WHERE id = ?");
            $stmt->execute([$newPaid, $id]);

            $db->commit();
            return ['success' => true];

        } catch (Exception $e) {
            $db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function count() {
        return $this->saleRepo->count();
    }
}
