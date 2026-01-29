<?php

namespace App\DataFixtures;

use App\Entity\Amenity;
use App\Entity\Booking;
use App\Entity\Property;
use App\Entity\Review;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        // Users
        $users = [];
        $passHash = $this->passwordHasher->hashPassword(new User(), 'password');
        
        // Admin/Test User
        $admin = new User();
        $admin->setEmail('admin@example.com');
        $admin->setFirstName('Admin');
        $admin->setLastName('User');
        $admin->setPassword($passHash);
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setCreatedAtValue();
        $manager->persist($admin);
        $users[] = $admin;

        for ($i = 0; $i < 20; $i++) {
            $user = new User();
            $user->setEmail($faker->unique()->email());
            $user->setFirstName($faker->firstName());
            $user->setLastName($faker->lastName());
            $user->setPassword($passHash);
            $user->setPhone($faker->phoneNumber());
            $user->setBio($faker->paragraph());
            $user->setCreatedAt(\DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-2 years', 'now')));
            $user->setUpdatedAt($user->getCreatedAt());
            
            $manager->persist($user);
            $users[] = $user;
        }

        // Amenities
        $amenityLabels = [
            ['Wi-Fi', 'fas fa-wifi'], 
            ['Piscine', 'fas fa-swimming-pool'], 
            ['Parking gratuit', 'fas fa-parking'], 
            ['Jacuzzi', 'fas fa-hot-tub'], 
            ['Cuisine', 'fas fa-utensils'], 
            ['Climatisation', 'fas fa-snowflake'], 
            ['Chauffage', 'fas fa-thermometer-three-quarters'], 
            ['Lave-linge', 'fas fa-tshirt'], 
            ['TV', 'fas fa-tv'], 
            ['Fer à repasser', 'fas fa-soap']
        ];
        $amenities = [];
        foreach ($amenityLabels as $data) {
            $amenity = new Amenity();
            $amenity->setName($data[0]);
            $amenity->setIcon($data[1]);
            $manager->persist($amenity);
            $amenities[] = $amenity;
        }

        // Properties
        $properties = [];
        for ($i = 0; $i < 40; $i++) {
            $property = new Property();
            $property->setTitle($faker->catchPhrase());
            $property->setDescription($faker->text(500));
            $property->setPricePerNight((string)$faker->randomFloat(2, 50, 500));
            $property->setHost($faker->randomElement($users));
            $property->setAddress($faker->streetAddress());
            $property->setCity($faker->city());
            $property->setPostalCode($faker->postcode());
            $property->setCountry('France');
            $property->setMaxGuests($faker->numberBetween(1, 10));
            $property->setBedrooms($faker->numberBetween(1, 5));
            $property->setBeds($faker->numberBetween(1, 8));
            $property->setBathrooms((string)$faker->numberBetween(1, 3));
            $property->setPropertyType($faker->randomElement(['Appartement', 'Maison', 'Villa', 'Chambre']));
            $property->setStatus('AVAILABLE');
            
            // Add some amenities
            $randomAmenities = $faker->randomElements($amenities, $faker->numberBetween(2, 6));
            foreach ($randomAmenities as $am) {
                $property->addAmenity($am);
            }
            
            $createdAt = $faker->dateTimeBetween('-2 years', 'now');
            $property->setCreatedAt(\DateTimeImmutable::createFromMutable($createdAt));
            $property->setUpdatedAt(\DateTimeImmutable::createFromMutable($createdAt));

            $manager->persist($property);
            $properties[] = $property;
        }

        // Bookings - Past and Future
        $bookings = [];
        for ($i = 0; $i < 100; $i++) {
            $booking = new Booking();
            $property = $faker->randomElement($properties);
            $guest = $faker->randomElement($users);
            
            // Avoid guest being the host
            $attempts = 0;
            while ($guest === $property->getHost() && $attempts < 10) {
                $guest = $faker->randomElement($users);
                $attempts++;
            }
            if ($guest === $property->getHost()) continue; // Skip if self-booking

            $booking->setProperty($property);
            $booking->setGuest($guest);
            
            // Randomly past or future
            $checkIn = $faker->dateTimeBetween('-1 year', '+6 months');
            $duration = $faker->numberBetween(1, 14);
            $checkOut = (clone $checkIn)->modify("+$duration days");
            
            $booking->setCheckInDate(\DateTimeImmutable::createFromMutable($checkIn));
            $booking->setCheckOutDate(\DateTimeImmutable::createFromMutable($checkOut));
            
            $booking->setNumberOfGuests($faker->numberBetween(1, $property->getMaxGuests()));
            $totalPrice = $booking->getNumberOfGuests() * (float)$property->getPricePerNight() * $duration;
            $booking->setTotalPrice((string)$totalPrice);
            
            $bookingCreatedAt = \DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-1 year', $checkIn));
            $booking->setCreatedAt($bookingCreatedAt);
            $booking->setUpdatedAt($bookingCreatedAt);
            
            if ($booking->getCheckOutDate() < new \DateTimeImmutable()) {
                $booking->setStatus('COMPLETED');
            } else {
                $booking->setStatus('CONFIRMED');
            }

            $manager->persist($booking);
            $bookings[] = $booking;
        }
        
        // Reviews (only for past bookings)
        foreach ($bookings as $booking) {
            if ($booking->getStatus() === 'COMPLETED') {
                // Guest reviews Host
                if ($faker->boolean(70)) {
                    $review = new Review();
                    $review->setBooking($booking);
                    $review->setReviewer($booking->getGuest());
                    $review->setReviewee($booking->getProperty()->getHost());
                    $review->setRating($faker->numberBetween(3, 5)); // Skew towards good reviews
                    $review->setComment($faker->paragraph());
                    $review->setIsFromGuest(true);
                    
                    $reviewDate = $faker->dateTimeBetween($booking->getCheckOutDate()->format('Y-m-d'), 'now');
                    $review->setCreatedAt(\DateTimeImmutable::createFromMutable($reviewDate));
                    $review->setUpdatedAt(\DateTimeImmutable::createFromMutable($reviewDate));
                    
                    $manager->persist($review);
                }
                
                // Host reviews Guest
                if ($faker->boolean(50)) {
                    $review = new Review();
                    $review->setBooking($booking);
                    $review->setReviewer($booking->getProperty()->getHost());
                    $review->setReviewee($booking->getGuest());
                    $review->setRating($faker->numberBetween(4, 5));
                    $review->setComment($faker->paragraph());
                    $review->setIsFromGuest(false);
                    
                     $reviewDate = $faker->dateTimeBetween($booking->getCheckOutDate()->format('Y-m-d'), 'now');
                    $review->setCreatedAt(\DateTimeImmutable::createFromMutable($reviewDate));
                    $review->setUpdatedAt(\DateTimeImmutable::createFromMutable($reviewDate));

                    $manager->persist($review);
                }
            }
        }

        $manager->flush();
    }
}
