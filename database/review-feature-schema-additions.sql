USE taster_db;

CREATE TABLE IF NOT EXISTS Tags (
    ID VARCHAR(255) PRIMARY KEY,
    Name VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS ReviewTags (
    ReviewID VARCHAR(255) NOT NULL,
    TagID VARCHAR(255) NOT NULL,
    PRIMARY KEY (ReviewID, TagID),
    FOREIGN KEY (ReviewID) REFERENCES Reviews(ID),
    FOREIGN KEY (TagID) REFERENCES Tags(ID)
);

CREATE TABLE IF NOT EXISTS ReviewUpvotes (
    ReviewID VARCHAR(255) NOT NULL,
    AccountID VARCHAR(255) NOT NULL,
    PRIMARY KEY (ReviewID, AccountID),
    FOREIGN KEY (ReviewID) REFERENCES Reviews(ID),
    FOREIGN KEY (AccountID) REFERENCES Accounts(ID)
);

ALTER TABLE Reviews
    ADD COLUMN QuantityUnit VARCHAR(20)
    NOT NULL DEFAULT 'serving';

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