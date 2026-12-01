# 1. Backend (PostgreSQL starts on its own as a Windows service)
cd c:\laragon\www\t421\backend
php artisan migrate:fresh --seed     # optional: resets to clean demo data
php artisan serve --port=8421

# 2. Optional, in a second terminal: instant chat (otherwise it refreshes every few seconds)
php artisan reverb:start

# 3. Mobile app
Restart the backend so your phone can reach it.
cd c:\laragon\www\t421\backend
php artisan serve --host=0.0.0.0 --port=8421

cd c:\laragon\www\t421\mobile
npx expo start

http://127.0.0.1:8421    Student website
http://127.0.0.1:8421/admin/login    Admin panel
http://127.0.0.1:8421/tutor/login    Tutor Panel

All demo accounts use the password password:

Account	Use it for
student@lisan.test	Student website and mobile app
tutor.omar@lisan.test	Tutor portal
admin@lisan.test	Admin panel

