<?php
include_once __DIR__ . '/../auth_check.php';
include_once __DIR__ . '/../db_connect.php';
include_once __DIR__ . '/../includes/security_helper.php';
include_once __DIR__ . '/../includes/db_helper.php';

$client_search = isset($_GET['client_search']) ? sanitize_input($_GET['client_search']) : '';

$sql_clients = "SELECT client_id, company_name, contact_person FROM clients";
if ($client_search) {
    $search_param = "%{$client_search}%";
    $sql_clients .= " WHERE company_name LIKE ? OR contact_person LIKE ? OR client_phone LIKE ? OR client_email LIKE ?";
    $result_clients = db_query_prepared($conn, $sql_clients . " ORDER BY company_name LIMIT 50", 'ssss', $search_param, $search_param, $search_param, $search_param);
} else {
    $result_clients = db_query_prepared($conn, $sql_clients . " ORDER BY company_name LIMIT 50");
}
?>

<a href="/atp_db_1/index.php?page=orders" class="btn btn-link mb-3">&larr; Назад до списку</a>

<h2 class="mb-4">Створити нове замовлення</h2>

<form action="index.php?page=orders&action=save" method="POST" class="card p-4 mx-auto" style="max-width: 800px;" id="orderForm">
    <?php echo csrf_field(); ?>
    
    <!-- Client Selection Section -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">1. Вибір клієнта</h5>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <label class="form-label"><strong>Варіант 1: Оберіть існуючого клієнта</strong></label>
                
                <!-- Client Search -->
                <div class="input-group mb-2">
                    <input type="text" id="client_search_input" class="form-control" placeholder="Пошук клієнта (назва, контакт, телефон, email)..." value="<?php echo htmlspecialchars($client_search); ?>">
                    <button type="button" class="btn btn-outline-secondary" onclick="searchClients()">Пошук</button>
                    <?php if($client_search): ?>
                        <a href="/atp_db_1/index.php?page=orders&action=add" class="btn btn-outline-secondary">Скинути</a>
                    <?php endif; ?>
                </div>
                
                <select id="client_id" name="client_id" class="form-select" onchange="toggleClientFields()">
                    <option value="">-- Оберіть клієнта зі списку --</option>
                    <?php
                    if ($result_clients && $result_clients->num_rows > 0) {
                        while($client = $result_clients->fetch_assoc()) {
                            $display_name = !empty($client['company_name']) ? $client['company_name'] : $client['contact_person'];
                            if (!empty($client['company_name']) && !empty($client['contact_person'])) {
                                $display_name .= ' (' . htmlspecialchars($client['contact_person']) . ')';
                            }
                            echo "<option value='" . $client['client_id'] . "'>" . htmlspecialchars($display_name) . "</option>";
                        }
                    } else {
                        echo "<option value='' disabled>Клієнти не знайдено. Створіть нового нижче.</option>";
                    }
                    ?>
                </select>
                <small class="text-muted">Або створіть нового клієнта нижче</small>
            </div>
            
            <hr>
            
            <div class="mb-3">
                <label class="form-label"><strong>Варіант 2: Створити нового клієнта</strong></label>
                <div class="alert alert-info mb-3">
                    <small><strong>Підказка:</strong> Можна вказати або назву компанії, або контактну особу (або обидва). Також потрібен принаймні один спосіб зв'язку: телефон або email.</small>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Назва компанії:</label>
                        <input type="text" id="new_company_name" name="new_company_name" class="form-control" placeholder='ТОВ "Назва" (необов\'язково)'>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Контактна особа:</label>
                        <input type="text" id="new_contact_person" name="new_contact_person" class="form-control" placeholder="ПІБ (необов'язково)">
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Телефон:</label>
                        <input type="text" id="new_client_phone" name="new_client_phone" class="form-control" placeholder="+380... (необов'язково, якщо є email)">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email:</label>
                        <input type="email" id="new_client_email" name="new_client_email" class="form-control" placeholder="email@example.com (необов'язково, якщо є телефон)">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Details Section -->
    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0">2. Деталі замовлення</h5>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <label for="cargo_description" class="form-label">Опис вантажу:</label>
                <textarea id="cargo_description" name="cargo_description" class="form-control" required placeholder="Напр., Будівельні матеріали, палети..."></textarea>
            </div>

            <div class="mb-3">
                <label for="cargo_weight_kg" class="form-label">Вага вантажу (кг):</label>
                <input type="number" id="cargo_weight_kg" name="cargo_weight_kg" class="form-control" min="1" step="1" required>
            </div>

            <div class="mb-3">
                <label for="origin_address" class="form-label">Адреса завантаження (Звідки):</label>
                <input type="text" id="origin_address" name="origin_address" class="form-control" required>
            </div>

            <div class="mb-3">
                <label for="destination_address" class="form-label">Адреса розвантаження (Куди):</label>
                <input type="text" id="destination_address" name="destination_address" class="form-control" required>
            </div>
        </div>
    </div>

    <div class="mb-3">
        <button type="submit" class="btn btn-primary btn-lg">Зберегти замовлення</button>
    </div>

</form>

<script>
function searchClients() {
    var search = document.getElementById('client_search_input').value;
    if (search) {
        window.location.href = '/atp_db_1/index.php?page=orders&action=add&client_search=' + encodeURIComponent(search);
    } else {
        window.location.href = '/atp_db_1/index.php?page=orders&action=add';
    }
}

function toggleClientFields() {
    var select = document.getElementById('client_id');
    var newClientFields = document.querySelectorAll('#new_company_name, #new_contact_person, #new_client_phone, #new_client_email');
    
    if (select.value) {
        
        newClientFields.forEach(function(field) {
            field.disabled = true;
            field.value = '';
        });
    } else {
        
        newClientFields.forEach(function(field) {
            field.disabled = false;
        });
    }
}

document.addEventListener('DOMContentLoaded', function() {
    toggleClientFields();
    
    
    document.getElementById('client_search_input').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            searchClients();
        }
    });
});
</script>

<?php $conn->close(); ?>
