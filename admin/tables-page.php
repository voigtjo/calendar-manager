<?php
function acal_tables_admin_page() {
    ?>
    <div class="wrap container mt-4">
        <h1 class="mb-4">Tischverwaltung</h1>

        <form id="table-form" class="mb-5">
            <input type="hidden" id="table-id" value="">

            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="table-name" class="form-label">Bezeichnung</label>
                    <input type="text" id="table-name" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label for="table-location" class="form-label">Bereich</label>
                    <input type="text" id="table-location" class="form-control" placeholder="z. B. Innen, Außen">
                </div>

                <div class="col-md-4">
                    <label for="table-seats" class="form-label">Plätze</label>
                    <input type="number" id="table-seats" class="form-control" min="1" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Speichern</button>
        </form>

        <hr>

        <h2 class="mb-3">Vorhandene Tische</h2>
        <div class="table-responsive">
            <table class="table table-striped align-middle" id="tables-list">
                <thead class="table-light">
                    <tr>
                        <th>Bezeichnung</th>
                        <th>Bereich</th>
                        <th>Plätze</th>
                        <th>Aktionen</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
    <?php
}
