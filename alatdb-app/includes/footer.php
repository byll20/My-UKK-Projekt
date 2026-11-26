    </main>
</div>
<script>
// Konfirmasi sebelum form dikirim: <form data-confirm="Yakin?">
document.addEventListener('submit', function (ev) {
    var pesan = ev.target.getAttribute('data-confirm');
    if (pesan && !confirm(pesan)) {
        ev.preventDefault();
    }
});
</script>
</body>
</html>
