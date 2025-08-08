<?php
function acal_customers_admin_page() {
    ?>
    <div class="wrap container mt-4">
        <h1 class="mb-4">Kundenverwaltung</h1>

        <form id="customer-form" class="mb-5">
            <input type="hidden" id="customer-id" value="">

            <!-- Zeile 1: E-Mail + Name & Telefon -->
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="customer-email" class="form-label"><strong>E-Mail</strong></label>
                    <input type="email" id="customer-email" name="customer-email" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label"><strong>Name & Telefon</strong></label>
                    <div class="d-flex gap-2">
                        <input type="text" id="customer-firstname" name="customer-firstname" placeholder="Vorname" class="form-control">
                        <input type="text" id="customer-lastname" name="customer-lastname" placeholder="Nachname" class="form-control">
                        <input type="text" id="customer-phone" name="customer-phone" placeholder="Telefon" class="form-control">
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Speichern</button>
        </form>

        <hr>

        <h2 class="mb-3">Vorhandene Kunden</h2>
        <div class="table-responsive">
            <table class="table table-striped align-middle" id="customers-list">
                <thead class="table-light">
                    <tr>
                        <th>Vorname</th>
                        <th>Nachname</th>
                        <th>E-Mail</th>
                        <th>Telefon</th>
                        <th>Aktionen</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
    <?php
}
