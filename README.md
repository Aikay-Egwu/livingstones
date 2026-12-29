# livingstones

## Child registration notifications

The parent receives an email and an in-app notification for each child added
through enrolment, the parent portal, or staff administration. While online
payments are unavailable, the email prominently asks parents to set up a Direct
Debit through their bank and includes the bank transfer details. These details
are not included in the in-app notification. The email includes the child's
assigned class and its monthly fee, including in the Direct Debit instructions.

Child registration accepts ages 3–16. The date picker and server exclude the
whole year three years back and later (for example, 2023 onwards in 2026).
Staff can define classes for ages 3–4; the default seeded classes still start at 5.

Staff can set an optional WhatsApp group link when creating or editing a class.
Parents can open their child's assigned class link from the child list or detail
page. Existing classes without a link continue to work without one.

Monthly fees are managed per class: ages 5–8 £6.99, ages 9–12 £7.99, and
ages 13–16 £8.99. Run `php artisan migrate` and `php artisan db:seed --class=ClassRoomSeeder`
to apply the class fees and seed the age groups. The global payment setting is
only the fallback for children without an assigned class. Re-running the seeder
adds missing classes without overwriting administrator edits. Automatic placement
leaves a child unassigned if no eligible class has space.
