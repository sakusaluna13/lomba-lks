
document.addEventListener('DOMContentLoaded', function () {

    // SIDEBAR MOBILE

    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');

    if (menuToggle && sidebar) {

        menuToggle.addEventListener('click', function () {
            sidebar.classList.toggle('show');
        });

        document.addEventListener('click', function (event) {

            if (
                !sidebar.contains(event.target) &&
                !menuToggle.contains(event.target)
            ) {
                sidebar.classList.remove('show');
            }

        });

    }

    // KONFIRMASI LOGOUT

    document.querySelectorAll('.logout-button').forEach(function (button) {

        button.addEventListener('click', function (event) {

            const yakin = confirm('Apakah Anda yakin ingin logout?');

            if (!yakin) {
                event.preventDefault();
            }

        });

    });

});
