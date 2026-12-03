-- Run this file with `mysql -u username -p < database/schema.sql` for
-- database setup. (On linux)
-- Recommend seeding order: event_seed-development.sql, then beer_catalog_data.sql

CREATE DATABASE IF NOT EXISTS taster_db;
USE taster_db;

CREATE TABLE IF NOT EXISTS Accounts (
    ID VARCHAR(255) PRIMARY KEY,
    DisplayName VARCHAR(100) NOT NULL,
    Email VARCHAR(255) UNIQUE NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS Events (
    ID VARCHAR(255) PRIMARY KEY,
    HostID VARCHAR(255),
    JoinCode VARCHAR(6) UNIQUE,
    Title VARCHAR(100) NOT NULL,
    Type VARCHAR(100) NOT NULL,
    State VARCHAR(100) NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    AnonymousReviews TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_events_host
        FOREIGN KEY (HostID) REFERENCES Accounts(ID)
);

CREATE TABLE IF NOT EXISTS Participants (
    ID VARCHAR(255) PRIMARY KEY,
    EventID VARCHAR(255) NOT NULL,
    AccountID VARCHAR(255),
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_participants_event
        FOREIGN KEY (EventID) REFERENCES Events(ID) ON DELETE CASCADE,
    CONSTRAINT fk_participants_account
        FOREIGN KEY (AccountID) REFERENCES Accounts(ID)
);

CREATE TABLE IF NOT EXISTS Events_Archive (
    ID VARCHAR(255) PRIMARY KEY,
    HostID VARCHAR(255),
    Title VARCHAR(100) NOT NULL,
    Type VARCHAR(100) NOT NULL,
    State VARCHAR(100) NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    AnonymousReviews TINYINT(1) NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS BeerCatalog (
    ID VARCHAR(255) PRIMARY KEY,
    Name VARCHAR(100) NOT NULL,
    Brewery VARCHAR(100),
    Type VARCHAR(100) NOT NULL,
    ABV DECIMAL(5, 2),
    IBU DECIMAL(5, 2),
    Description VARCHAR(500),
    AccountID VARCHAR(255),
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_beer_catalog_account
        FOREIGN KEY (AccountID) REFERENCES Accounts(ID)
);

CREATE TABLE IF NOT EXISTS Reviews (
    ID VARCHAR(255) PRIMARY KEY,
    ParticipantID VARCHAR(255),
    BeerID VARCHAR(255),
    Rating INT NOT NULL,
    Quantity DECIMAL(5, 2),
    QuantityUnit VARCHAR(20) NOT NULL DEFAULT 'serving',
    Comment VARCHAR(500),
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reviews_beer
        FOREIGN KEY (BeerID) REFERENCES BeerCatalog(ID),
    CONSTRAINT fk_reviews_participant
        FOREIGN KEY (ParticipantID) REFERENCES Participants(ID)
);

CREATE TABLE IF NOT EXISTS BeerContainer (
    ID VARCHAR(255) PRIMARY KEY,
    EventID VARCHAR(255),
    Name VARCHAR(100) NOT NULL,
    Type VARCHAR(50) NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_beer_container_event
        FOREIGN KEY (EventID) REFERENCES Events(ID)
);

CREATE TABLE IF NOT EXISTS ContainerBeers (
    ContainerID VARCHAR(255),
    EventID VARCHAR(255),
    BeerID VARCHAR(255),
    CONSTRAINT uq_container_beer UNIQUE (ContainerID, BeerID),
    CONSTRAINT uq_event_beer UNIQUE (EventID, BeerID),
    CONSTRAINT fk_container_beers_container
        FOREIGN KEY (ContainerID) REFERENCES BeerContainer(ID),
    CONSTRAINT fk_containers_beers_event
        FOREIGN KEY (EventID) REFERENCES Events(ID),
    CONSTRAINT fk_container_beers_beer
        FOREIGN KEY (BeerID) REFERENCES BeerCatalog(ID)
);

CREATE TABLE IF NOT EXISTS FavoriteBeers (
    BeerID VARCHAR(255),
    AccountID VARCHAR(255),
    CONSTRAINT fk_favorite_beers_beer
        FOREIGN KEY (BeerID) REFERENCES BeerCatalog(ID),
    CONSTRAINT fk_favorite_beers_account
        FOREIGN KEY (AccountID) REFERENCES Accounts(ID)
);

CREATE TABLE IF NOT EXISTS Tags (
    ID VARCHAR(255) PRIMARY KEY,
    Name VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS ReviewTags (
    ReviewID VARCHAR(255) NOT NULL,
    TagID VARCHAR(255) NOT NULL,
    PRIMARY KEY (ReviewID, TagID),
    CONSTRAINT fk_review_tags_review
        FOREIGN KEY (ReviewID) REFERENCES Reviews(ID),
    CONSTRAINT fk_review_tags_tag
        FOREIGN KEY (TagID) REFERENCES Tags(ID)
);

CREATE TABLE IF NOT EXISTS ReviewUpvotes (
    ReviewID VARCHAR(255) NOT NULL,
    AccountID VARCHAR(255) NOT NULL,
    PRIMARY KEY (ReviewID, AccountID),
    CONSTRAINT fk_review_upvotes_review
        FOREIGN KEY (ReviewID) REFERENCES Reviews(ID),
    CONSTRAINT fk_review_upvotes_account
        FOREIGN KEY (AccountID) REFERENCES Accounts(ID)
);

INSERT IGNORE INTO Tags (ID, Name) VALUES
    ('tag-bitter', 'bitter'),
    ('tag-citrusy', 'citrusy'),
    ('tag-crisp', 'crisp'),
    ('tag-fruity', 'fruity'),
    ('tag-hoppy', 'hoppy'),
    ('tag-malty', 'malty'),
    ('tag-roasty', 'roasty'),
    ('tag-smooth', 'smooth'),
    ('tag-sour', 'sour'),
    ('tag-spicy', 'spicy'),
    ('tag-sweet', 'sweet');
