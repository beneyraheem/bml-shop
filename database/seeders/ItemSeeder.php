<?php

namespace Database\Seeders;

use App\Models\Item;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $items = [
            [
                'title' => 'Wireless Bluetooth Headphones',
                'description' => 'Premium over-ear headphones with active noise cancellation, 30-hour battery life, and crystal-clear sound quality. Perfect for music lovers and professionals.',
                'amount' => 12900, // MVR 129.00
                'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=400&h=400&fit=crop',
            ],
            [
                'title' => 'Smart Watch Pro',
                'description' => 'Feature-packed smartwatch with fitness tracking, heart rate monitor, GPS, and 7-day battery life. Stay connected and healthy.',
                'amount' => 24900, // MVR 249.00
                'image' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=400&h=400&fit=crop',
            ],
            [
                'title' => 'Laptop Backpack',
                'description' => 'Durable and stylish laptop backpack with multiple compartments, USB charging port, and water-resistant material. Fits laptops up to 15.6 inches.',
                'amount' => 6900, // MVR 69.00
                'image' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=400&h=400&fit=crop',
            ],
            [
                'title' => 'Mechanical Gaming Keyboard',
                'description' => 'RGB backlit mechanical keyboard with customizable keys, anti-ghosting technology, and durable construction. Perfect for gaming and typing.',
                'amount' => 8900, // MVR 89.00
                'image' => 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?w=400&h=400&fit=crop',
            ],
            [
                'title' => 'Portable Bluetooth Speaker',
                'description' => 'Waterproof portable speaker with 360° sound, 20-hour battery life, and built-in microphone. Take your music anywhere.',
                'amount' => 5900, // MVR 59.00
                'image' => 'https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?w=400&h=400&fit=crop',
            ],
            [
                'title' => 'Wireless Mouse',
                'description' => 'Ergonomic wireless mouse with precision tracking, programmable buttons, and long battery life. Comfortable for all-day use.',
                'amount' => 3900, // MVR 39.00
                'image' => 'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?w=400&h=400&fit=crop',
            ],
            [
                'title' => 'USB-C Hub Adapter',
                'description' => '7-in-1 USB-C hub with HDMI, USB 3.0 ports, SD card reader, and power delivery. Essential for modern laptops.',
                'amount' => 4900, // MVR 49.00
                'image' => 'https://images.unsplash.com/photo-1625948515291-69613efd103f?w=400&h=400&fit=crop',
            ],
            [
                'title' => 'Desk Lamp with Wireless Charging',
                'description' => 'Modern LED desk lamp with wireless charging pad, adjustable brightness, and multiple color temperatures. Perfect for any workspace.',
                'amount' => 7900, // MVR 79.00
                'image' => 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?w=400&h=400&fit=crop',
            ],
            [
                'title' => 'Phone Stand Holder',
                'description' => 'Adjustable aluminum phone stand with anti-slip padding. Compatible with all smartphones and tablets. Sleek and sturdy design.',
                'amount' => 2900, // MVR 29.00
                'image' => 'https://images.unsplash.com/photo-1601784551446-20c9e07cdbdb?w=400&h=400&fit=crop',
            ],
        ];

        foreach ($items as $item) {
            Item::create($item);
        }
    }
}
