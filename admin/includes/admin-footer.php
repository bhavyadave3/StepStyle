</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    document
        .querySelectorAll('a[data-confirm]')
        .forEach(function (link) {

            link.addEventListener('click', function (event) {

                const message =
                    this.dataset.confirm || 'Are you sure?';

                if (!window.confirm(message)) {
                    event.preventDefault();
                }

            });

        });

});
</script>

</body>
</html>