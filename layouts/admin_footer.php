
</main>
<!-- ========== END MAIN CONTENT ========== -->

<script>
    // Auto hide alert setelah 5 detik
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });
</script>