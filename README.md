# livingstones

## Child registration notifications

The parent receives an email and an in-app notification for each child added
through enrolment, the parent portal, or staff administration. While online
payments are unavailable, the email prominently asks parents to set up a Direct
Debit through their bank and includes the bank transfer details. These details
are not included in the in-app notification. The email includes the child's
assigned class and its monthly fee, including in the Direct Debit instructions.

Monthly fees are managed per class: ages 5–8 £6.99, ages 9–12 £7.99, and
ages 13–16 £8.99. Run `php artisan migrate` and `php artisan db:seed --class=ClassRoomSeeder`
to apply the class fees and seed the age groups. The global payment setting is
only the fallback for children without an assigned class. Re-running the seeder
adds missing classes without overwriting administrator edits. Automatic placement
leaves a child unassigned if no eligible class has space.
