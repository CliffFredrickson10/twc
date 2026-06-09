-- Add Brand and Dress Tables to Wedding Collective Database

USE wedding_collective;

-- Brands table
CREATE TABLE IF NOT EXISTS brands (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    country VARCHAR(100),
    website VARCHAR(255),
    logo_url VARCHAR(255),
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Dresses table
CREATE TABLE IF NOT EXISTS dresses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    brand_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    style VARCHAR(100),
    silhouette VARCHAR(100),
    fabric TEXT,
    neckline VARCHAR(100),
    price DECIMAL(10,2),
    size_range VARCHAR(100),
    color VARCHAR(100) DEFAULT 'White/Ivory',
    image_url VARCHAR(255),
    is_available TINYINT(1) DEFAULT 1,
    featured TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE CASCADE,
    INDEX idx_brand (brand_id),
    INDEX idx_available (is_available),
    INDEX idx_featured (featured)
);

-- Insert sample brands
INSERT INTO brands (name, description, country, display_order) VALUES
('Vera Wang', 'Renowned for sophisticated, modern designs that redefine bridal fashion with contemporary elegance and impeccable craftsmanship.', 'USA', 1),
('Pronovias', 'Spanish luxury bridal house celebrated for timeless elegance, exquisite detailing, and romantic silhouettes since 1922.', 'Spain', 2),
('Maggie Sottero', 'Creating affordable luxury with vintage-inspired designs, intricate beadwork, and figure-flattering silhouettes.', 'Australia', 3),
('Monique Lhuillier', 'Dreamy, romantic gowns featuring ethereal fabrics, delicate embroidery, and feminine sophistication.', 'Philippines/USA', 4),
('Hayley Paige', 'Bold, whimsical designs with unexpected details, vibrant colors, and modern bridal style.', 'USA', 5),
('Jenny Packham', 'British glamour meets Art Deco inspiration with hand-embellished gowns and vintage Hollywood elegance.', 'UK', 6),
('Berta', 'Daring, fashion-forward designs featuring intricate embroidery, sheer fabrics, and show-stopping details.', 'Israel', 7),
('Stella York', 'Contemporary elegance with luxurious fabrics, modern silhouettes, and affordable sophistication.', 'Australia', 8);

-- Insert sample dresses for each brand
-- Vera Wang Dresses
INSERT INTO dresses (brand_id, name, description, style, silhouette, fabric, neckline, price, size_range, featured) VALUES
(1, 'The Luxe Ballgown', 'A stunning ivory ballgown featuring layers of silk organza, hand-sewn crystal embellishments on the bodice, and a dramatic cathedral train. This dress embodies modern sophistication with its clean lines and structured silhouette.', 'Modern Luxury', 'Ball Gown', 'Silk Organza, Tulle', 'Sweetheart', 89999.00, '2-24', 1),
(1, 'Minimalist Sheath', 'Sleek and contemporary, this ivory sheath dress features a bias-cut silk crepe that moves effortlessly. The cowl back adds drama while maintaining elegant simplicity.', 'Modern Minimalist', 'Sheath', 'Silk Crepe', 'V-Neck', 67500.00, '0-20', 0),
(1, 'Romantic Tulle Dream', 'Soft blush tulle layers create an ethereal, romantic look. Delicate floral appliqués cascade down the skirt, while the structured bodice provides perfect support.', 'Romantic', 'A-Line', 'Tulle, Lace', 'Illusion', 75000.00, '2-26', 1);

-- Pronovias Dresses
INSERT INTO dresses (brand_id, name, description, style, silhouette, fabric, neckline, price, size_range, featured) VALUES
(2, 'Barcelona Lace Mermaid', 'Exquisite Spanish lace hugs your curves in this show-stopping mermaid gown. Features include a plunging V-neckline, illusion back, and detachable overskirt for versatility.', 'Classic Elegance', 'Mermaid', 'French Lace, Tulle', 'V-Neck', 85000.00, '4-22', 1),
(2, 'Mikado Princess Ball', 'Luxurious mikado silk creates this regal ballgown with dramatic pockets and a subtle train. The bateau neckline and open back balance tradition with contemporary style.', 'Classic Princess', 'Ball Gown', 'Mikado Silk', 'Bateau', 72000.00, '2-24', 0),
(2, 'Romantic Garden Tea', 'A tea-length gown perfect for garden weddings. Delicate floral embroidery adorns ivory tulle, with a fitted bodice and full swing skirt that dances with movement.', 'Vintage Romance', 'Tea-Length', 'Tulle, Embroidered Lace', 'Off-Shoulder', 58000.00, '0-18', 1);

-- Maggie Sottero Dresses
INSERT INTO dresses (brand_id, name, description, style, silhouette, fabric, neckline, price, size_range, featured) VALUES
(3, 'Vintage Beaded Beauty', 'Intricate beading and sequins cover this fit-and-flare gown inspired by 1920s glamour. The sheer illusion back features crystal buttons trailing to the hem.', 'Vintage Glam', 'Fit-and-Flare', 'Lace, Tulle', 'Sweetheart', 42500.00, '2-28', 1),
(3, 'Bohemian Lace Dream', 'Free-spirited and romantic, this A-line features all-over lace with flowy sleeves and a relaxed silhouette perfect for beach or garden ceremonies.', 'Bohemian', 'A-Line', 'Chiffon, Lace', 'V-Neck', 38000.00, '0-24', 0),
(3, 'Classic Ballroom', 'Timeless elegance in a structured ballgown with chapel train. Satin bodice with hand-sewn crystal belt transitions to layers of soft tulle.', 'Classic', 'Ball Gown', 'Satin, Tulle', 'Strapless', 45000.00, '2-26', 1);

-- Monique Lhuillier Dresses
INSERT INTO dresses (brand_id, name, description, style, silhouette, fabric, neckline, price, size_range, featured) VALUES
(4, 'Ethereal Silk Fantasy', 'Delicate silk chiffon flows in this dreamy A-line gown. Hand-embroidered florals cascade from the bodice, creating a whimsical garden effect.', 'Romantic Fantasy', 'A-Line', 'Silk Chiffon', 'Illusion', 95000.00, '0-20', 1),
(4, 'Blush Ballgown Royalty', 'Soft blush tulle creates layers of romance in this princess ballgown. The embroidered bodice sparkles with crystal and pearl details.', 'Romantic Princess', 'Ball Gown', 'Tulle, Lace', 'Sweetheart', 88000.00, '2-24', 1),
(4, 'Modern Silk Slip', 'Sophisticated simplicity in bias-cut silk charmeuse. The cowl neckline and low back create a sleek, modern silhouette with old Hollywood glamour.', 'Modern Romance', 'Sheath', 'Silk Charmeuse', 'Cowl', 78000.00, '0-16', 0);

-- Hayley Paige Dresses
INSERT INTO dresses (brand_id, name, description, style, silhouette, fabric, neckline, price, size_range, featured) VALUES
(5, 'Blush & Gold Goddess', 'Daring and unique, this blush gown features gold embroidery, a plunging neckline, and unexpected tulle details. A statement piece for the bold bride.', 'Bold Modern', 'A-Line', 'Tulle, Embroidered Net', 'Plunging V', 82000.00, '0-22', 1),
(6, 'Art Deco Gatsby', 'Channel the roaring twenties with this beaded masterpiece. Geometric patterns of crystals and pearls create stunning Art Deco motifs on ivory silk.', 'Vintage Glam', 'Sheath', 'Silk, Beaded Tulle', 'V-Neck', 92000.00, '4-20', 1),
(7, 'Bejeweled Illusion Mermaid', 'Show-stopping drama with sheer paneling, crystal embellishments, and a dramatic train. This fitted mermaid is designed to turn heads.', 'Fashion Forward', 'Mermaid', 'Lace, Illusion Tulle', 'Deep V', 125000.00, '2-18', 1),
(8, 'Contemporary Lace A-Line', 'Modern sophistication meets timeless romance. Graphic lace creates striking patterns on this flattering A-line with subtle sparkle and clean lines.', 'Modern Classic', 'A-Line', 'Lace, Tulle', 'Illusion', 52000.00, '0-26', 1);

-- Additional dresses for variety
INSERT INTO dresses (brand_id, name, description, style, silhouette, fabric, neckline, price, size_range) VALUES
(1, 'Structured Mikado', 'Architectural beauty in luxurious mikado. Clean lines, statement bow, and modern elegance for the contemporary bride.', 'Modern', 'A-Line', 'Mikado', 'Bateau', 71000.00, '2-22'),
(2, 'Chantilly Lace Romance', 'Delicate Chantilly lace creates an heirloom-quality gown. Fitted through the bodice with a flowing skirt and chapel train.', 'Romantic', 'Fit-and-Flare', 'Chantilly Lace', 'Illusion', 79000.00, '0-24'),
(3, 'Rustic Boho Charm', 'Perfect for outdoor weddings. Soft lace, flutter sleeves, and effortless elegance with a relaxed, romantic vibe.', 'Bohemian', 'A-Line', 'Lace, Chiffon', 'V-Neck', 39500.00, '2-26'),
(4, 'Fairy Tale Tulle', 'Layers upon layers of the finest tulle create a cloud-like skirt. Embroidered bodice and romantic floral details.', 'Fairy Tale', 'Ball Gown', 'Tulle', 'Sweetheart', 91000.00, '0-22'),
(5, 'Edgy Two-Piece', 'Break tradition with this modern two-piece set. Crop top with beading and high-waist skirt with pockets and a slit.', 'Modern Edgy', 'Separates', 'Lace, Crepe', 'Strapless', 68000.00, '0-20'),
(6, 'Old Hollywood Glam', 'Liquid silk satin drapes beautifully in this figure-hugging column gown. Cowl back and minimalist elegance steal the show.', 'Vintage Hollywood', 'Column', 'Silk Satin', 'Halter', 87000.00, '2-18'),
(7, 'Haute Couture Illusion', 'High fashion meets bridal. Intricate beading on sheer fabric creates the illusion of a naked dress with strategic coverage.', 'Haute Couture', 'Sheath', 'Illusion Tulle', 'Plunging', 135000.00, '0-16'),
(8, 'Timeless Satin Classic', 'Pure, simple elegance. Luxurious satin, clean lines, and a flattering fit for the bride who loves understated beauty.', 'Classic', 'A-Line', 'Satin', 'Sweetheart', 48000.00, '2-28');
