<?php

// Solution pages: printers by kind of business. Tasks go in the order of App\Support\Solutions 'sections'.
return [
    'nav' => 'Solutions',
    'tag' => '// Solutions',
    'title' => 'A printer for your business',
    'sub' => 'Choose your industry: we show which printer does which job and the models that suit it.',
    'meta' => 'Xprinter printers for shops, cafes, pharmacies, clinics, warehouses, delivery and manufacturing: tasks, tips and models.',
    'count' => 'Models: :count',
    'tasks' => 'What you print',
    'models' => 'Suitable models',
    'models_sub' => 'Dealers set the prices. The card shows the lowest one.',
    'all' => 'All: :count',
    'tips' => 'What to look at when choosing',
    'articles' => 'Setup guides',
    'empty' => 'No models have been picked for this industry yet. Describe your task and dealers in your region will get the request.',
    'ask_title' => 'Not sure which model fits?',
    'ask_text' => 'Describe your task: dealers in your region will suggest a model and a price.',
    'ask' => 'Send a request to dealers',
    'others' => 'Other industries',
    'more' => 'Learn more',
    'all_link' => 'All solutions',
    'items' => [
        'shop' => [
            'name' => 'Shops and supermarkets',
            'title' => 'Printers for shops and supermarkets',
            'sub' => 'Receipts at the checkout, price labels on the shelf, barcodes in the stockroom: a suitable Xprinter model for each task.',
            'tasks' => [
                ['title' => 'Checkout receipts', 'text' => 'A fast 80 mm printer with an auto-cutter keeps the queue moving.'],
                ['title' => 'Price labels and barcodes', 'text' => 'Prints the name, price and barcode of a product on a label.'],
                ['title' => 'Printing at the shelf', 'text' => 'With a mobile printer you change price labels without leaving the sales floor.'],
            ],
            'tips' => [
                'For a busy checkout choose a model faster than 200 mm/s with an auto-cutter.',
                'Check which connection your POS software supports: USB, LAN or Bluetooth.',
                'Measure your label: 2, 3 and 4 inch printers take different widths.',
            ],
        ],
        'cafe' => [
            'name' => 'Cafes and restaurants',
            'title' => 'Printers for cafes and restaurants',
            'sub' => 'The order reaches the kitchen at once, and the guest does not wait for the receipt.',
            'tasks' => [
                ['title' => 'Kitchen orders', 'text' => 'An 80 mm kitchen printer prints the order right by the cook.'],
                ['title' => 'Guest receipts', 'text' => 'A 58 or 80 mm receipt printer at the till.'],
                ['title' => 'Takeaway stickers', 'text' => 'A label with the dish and order number goes on the package.'],
            ],
            'tips' => [
                'If several tills print to one kitchen printer, choose a model with LAN or Wi-Fi.',
                'For the kitchen look for the “For kitchens” mark in the catalog.',
                'If there is little room at the till, a 58 mm printer is more compact.',
            ],
        ],
        'pharmacy' => [
            'name' => 'Pharmacies',
            'title' => 'Printers for pharmacies',
            'sub' => 'Receipts at the till and a small, sharp label that fits a medicine box.',
            'tasks' => [
                ['title' => 'Checkout receipts', 'text' => 'A receipt printer with an auto-cutter speeds up the queue.'],
                ['title' => 'Price and barcode', 'text' => 'The label shows the medicine, price, batch and expiry date.'],
                ['title' => 'Labels for small boxes', 'text' => 'A 2 inch printer prints on narrow labels.'],
            ],
            'tips' => [
                'A tiny code on a small label is sharper at 300 DPI.',
                'If you need DataMatrix or QR, use the “2D codes” filter in the catalog.',
                'Receipts and labels usually need two separate printers.',
            ],
        ],
        'marketplace' => [
            'name' => 'Marketplace sellers',
            'title' => 'Printers for marketplace sellers',
            'sub' => 'Shipping and product labels for Uzum, Yandex Market and other marketplaces.',
            'tasks' => [
                ['title' => 'Shipping labels', 'text' => 'Printers made for postal and shipping labels.'],
                ['title' => 'Large labels, 100 mm', 'text' => 'A 4 inch printer prints the label at full size.'],
                ['title' => 'Product barcodes', 'text' => 'A 3 inch printer for smaller labels.'],
            ],
            'tips' => [
                'Check the label size your marketplace requires first: the printer width depends on it.',
                'A direct thermal printer needs no ribbon, which is enough for a shipping label.',
                'If you print from a phone, choose a model with Bluetooth or Wi-Fi.',
            ],
        ],
        'medical' => [
            'name' => 'Clinics',
            'title' => 'Printers for clinics and hospitals',
            'sub' => 'Patient wristbands, tube labels and receipts at the front desk.',
            'tasks' => [
                ['title' => 'Patient wristbands', 'text' => 'Dedicated printers put the name, date and barcode on a wristband.'],
                ['title' => 'Labels for tests and records', 'text' => 'Stickers for tubes, samples and files.'],
                ['title' => 'Cash desk and reception', 'text' => 'A printer for payment receipts.'],
            ],
            'tips' => [
                'Wristbands need a wristband printer, not an ordinary label printer.',
                'For a tiny code on a tube look at 300 DPI models.',
                'For labels that are kept for long, choose a thermal transfer printer with ribbon.',
            ],
        ],
        'courier' => [
            'name' => 'Delivery',
            'title' => 'Printers for delivery services',
            'sub' => 'Shipping labels in the warehouse, receipts and stickers on the road.',
            'tasks' => [
                ['title' => 'Waybills and shipping labels', 'text' => '4 inch shipping printers.'],
                ['title' => 'Receipts at the door', 'text' => 'The courier prints a receipt on the spot with a mobile printer.'],
                ['title' => 'Labels on the road', 'text' => 'A battery-powered mobile label printer.'],
            ],
            'tips' => [
                'For couriers compare battery capacity and weight.',
                'Check whether the courier\'s phone is Android or iOS and use the “Operating system” filter.',
                'In a sorting center a printer with Wi-Fi or LAN is more convenient.',
            ],
        ],
        'warehouse' => [
            'name' => 'Warehouses and logistics',
            'title' => 'Printers for warehouses and logistics',
            'sub' => 'A sharp barcode on the shelf, box and parcel makes goods easy to find and count.',
            'tasks' => [
                ['title' => 'Box and pallet labels', 'text' => '4 inch label printers.'],
                ['title' => 'High volumes', 'text' => 'Industrial printers that work all day.'],
                ['title' => 'Labels at the shelf', 'text' => 'A mobile printer marks shelves and goods on the spot.'],
            ],
            'tips' => [
                'For shelf labels that stay for long, choose a thermal transfer printer with ribbon.',
                'If several computers share a printer, you need LAN or Wi-Fi.',
                'Check which command language your warehouse software uses: TSPL, ZPL or EPL.',
            ],
        ],
        'factory' => [
            'name' => 'Manufacturing',
            'title' => 'Printers for manufacturing',
            'sub' => 'Industrial and thermal transfer printers for marking products, packaging and batches.',
            'tasks' => [
                ['title' => 'Non-stop printing', 'text' => 'Industrial printers for high volumes.'],
                ['title' => 'Durable labels', 'text' => 'Thermal transfer printing uses a ribbon and does not darken with heat.'],
                ['title' => 'RFID tags', 'text' => 'Prints the label and writes the RFID chip.'],
            ],
            'tips' => [
                'Work out how many labels you need a day: an industrial model is made for high volumes.',
                'Match the ribbon to the label material: paper or film.',
                'For a code on a small part choose a 300 DPI model.',
            ],
        ],
    ],
];
