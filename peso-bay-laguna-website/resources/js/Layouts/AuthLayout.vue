<template>
    <div class="login-container">
        <div class="overlay"></div>
        <div class="login-content flex flex-col items-center justify-center px-6 py-8 mx-auto h-screen">
            <div class="w-full bg-white rounded-lg shadow-md sm:max-w-md md:w-96 p-6 absolute">
                <slot>
                    <!-- Main -->
                </slot>
            </div>
        </div>
    </div>
</template>

<style scoped>
.login-container,
.reg-container {
    background-image: url('/images/logo/background.png');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    height: 100vh;
}

.overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(to bottom right, rgba(34, 197, 94, 0.8), rgba(29, 78, 216, 0.8));
    z-index: 1;
}

.login-content,
.reg-content {
    position: relative;
    z-index: 2;
}
</style>
