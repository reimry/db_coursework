<?php
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../includes/db_helper.php';
include_once __DIR__ . '/../includes/security_helper.php';
$result_orders = db_query_prepared($conn, "SELECT O.order_id, C.company_name, O.cargo_description, O.destination_address 
               FROM orders O 
               JOIN clients C ON O.client_id = C.client_id 
               WHERE O.status = ?", 's', 'new');
$result_drivers = db_query_prepared($conn, "SELECT driver_id, full_name, license_category, status FROM drivers WHERE status NOT IN ('on_vacation', 'fired', 'reserved') ORDER BY status ASC, full_name ASC");
$result_vehicles = db_query_prepared($conn, "SELECT vehicle_id, model, license_plate, load_capacity_kg, status FROM vehicles WHERE status NOT IN ('in_repair', 'decommissioned', 'reserved') ORDER BY status ASC, model ASC");
?>
<a href="/atp_db_1/index.php?page=trips" class="btn btn-link mb-3">&larr; Назад до рейсів</a>
<h2 class="mb-3">Призначення нового рейсу</h2>
<p class="text-muted mb-4">Оберіть замовлення та призначте на нього вільний екіпаж.</p>
<form action="/atp_db_1/trips/save_trip.php" method="POST" class="card p-4 mx-auto" style="max-width: 600px;">
    <?php echo csrf_field(); ?>
    <div class="mb-3">
        <label for="order_id" class="form-label">1. Оберіть нове замовлення:</label>
        <select id="order_id" name="order_id" class="form-select" required>
            <option value="">-- Список замовлень --</option>
            <?php
            if ($result_orders->num_rows > 0) {
                while($row = $result_orders->fetch_assoc()) {
                    $text = "ID:{$row['order_id']} | " . htmlspecialchars($row['company_name']) . " | " . htmlspecialchars($row['destination_address']);
                    echo "<option value='" . $row['order_id'] . "'>" . $text . "</option>";
                }
            } else {
                echo "<option value='' disabled>Немає нових замовлень</option>";
            }
            ?>
        </select>
    </div>
    <div class="mb-3">
        <label for="driver_id" class="form-label">2. Оберіть водія:</label>
        <select id="driver_id" name="driver_id" class="form-select" required>
            <option value="">-- Оберіть водія --</option>
            <?php
            if ($result_drivers->num_rows > 0) {
                while($row = $result_drivers->fetch_assoc()) {
                    $is_busy = ($row['status'] == 'on_trip');
                    $disabled = $is_busy ? "disabled style='color:#999;'" : "style='color:#000; font-weight:bold;'";
                    $marker = $is_busy ? "(В рейсі)" : "";
                    echo "<option value='{$row['driver_id']}' $disabled>
                            $marker {$row['full_name']} (Кат: {$row['license_category']})
                          </option>";
                }
            }
            ?>
        </select>
    </div>
    <div class="mb-3">
        <label for="vehicle_id" class="form-label">3. Оберіть автомобіль:</label>
        <select id="vehicle_id" name="vehicle_id" class="form-select" required>
            <option value="">-- Оберіть авто --</option>
            <?php
            if ($result_vehicles->num_rows > 0) {
                while($row = $result_vehicles->fetch_assoc()) {
                    $is_busy = ($row['status'] == 'on_trip');
                    $disabled = $is_busy ? "disabled style='color:#999;'" : "style='color:#000; font-weight:bold;'";
                    $marker = $is_busy ? "(В рейсі)" : "";
                    echo "<option value='{$row['vehicle_id']}' $disabled>
                            $marker {$row['model']} ({$row['license_plate']}) - {$row['load_capacity_kg']}кг
                          </option>";
                }
            }
            ?>
        </select>
    </div>
    <div class="mb-3">
        <button type="submit" class="btn btn-primary">Сформувати рейс</button>
    </div>
</form>