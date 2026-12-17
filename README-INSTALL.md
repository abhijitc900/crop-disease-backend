# Backend overlay instructions

Copy the contents of this directory into a newly created Laravel project root.

After copying:
1. Add `ankane/onnxruntime` with Composer.
2. Add the ONNX Runtime vendor check Composer scripts as described in the root README.
3. Download model files using `bash scripts/download-model.sh`.
4. Configure `.env`, create MySQL database and run `php artisan migrate`.
5. Ensure `routes/api.php` is loaded by your Laravel version. Laravel 11+ fresh projects created with `laravel new` or `composer create-project` normally expose API routing after `php artisan install:api`. If needed, run `php artisan install:api` first, then restore/merge this `routes/api.php`.
