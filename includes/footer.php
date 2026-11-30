        </main>
    </div>
</div>

<div id="modalFoto" class="modal-overlay" style="display:none;">
    <div class="modal-card">
        <div class="modal-header">
            <span id="modalFotoJudul">Kartu Identitas</span>
            <button type="button" id="tutupModalFoto" class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <img id="modalFotoImg" src="" alt="Foto Identitas">
        </div>
    </div>
</div>

<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body>
</html>
