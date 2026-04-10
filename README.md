# Kahuna INC smart appliances Product Registration Platform
## Project Brief

Kahuna Inc. is a manufacturer of smart home appliances. They wish to implement a portal where 
customers can register their appliances. Once registered, customers will be able to check on their products, 
and see information such as serial number, purchase date, warranty time left and so on.  

## Requirements
- Docker
- Postman (for testing)

## Setup
1. Clone the repository
2. Start Docker
3. Import the database
4. Configure the .env file

## Database Design
### Database info

- Database file location:
    - Database: sc-bed-finalproject-env/support/db.sql
    - ERD (Entity Relation Diagram): sc-bed-finalproject-env/support/db.erd
    - ERD: ![ERD](assets/kahuna-ERD.png)
- Database name: kahuna
- Database type: MariaDB
- Access to database: 
    - Connection: kahuna
    - Password: root


### Database structure
The database consists four tables as follows:

#### Products table
Table Products contains the attributes of the products being offered by Kahuna. The data cannot be modified by users after added to the database, these are the products that will be pourchased by customers.

##### Columns:
 - id *(Auto-generated unique identifier)*
    - type: integer
    - not null
    - auto increment
    - primary key
- serial *(Uniuqe serial number for each of the products, user provided data)*
    - type: varchar(255)
    - not null

- name *(Product name, user provided data)*
    - type: varchar(255)
    - not null

- warrantyLength *(Length of warranty in years, user provided data)*
    - type: int(11)
    - not null

#### Users table
The Users table contains information about the user of the platform. There are two possibilities in terms of access level: one can be either *admin* or *client*. Level *admin* has all the access as *client*, extended by the option of adding products to the database.

##### Columns:
- id *(Auto-generated unique identifier)*
    - type: integer
    - not null
    - auto increment
    - primary key
- email *(unique to all users, user provided data)*
    - type: varchar(255)
    - not null
    - unique
- password *(user provided data)*
    - type: varchar(255)
    - not null
- accessLevel *(user provided data)*
    - type: enum(client, admin)
    - default: client
    - not null

#### Registrations table
The Registrations table contains information about registered products. The warranty starts counting back from the time of registration. There is no separate column for remaining warranty, the calculation in PHP *(Registrations.php, Registration class)* has the function to calculate in the moment of requesting data about the registered item.

Users with all access level can register items. 

To register an item the user will need to be logged in. Required information: serial number of the product, access token. *(Full description in Postman section/ Register an item *article*)*

##### Columns:
- id *(Auto-generated unique identifier)*
    - type: integer
    - not null
    - auto increment
    - primary key
- user_id 
    - foreign key constrain *(reference: Users table id column)*
    - type: integer
- product_id
    - foreign key constrain *(reference: Products table id column)*
    - type: integer
- serial *(user provided data)*
    - type: varchar(255)
    - not null
    - unique
- registered_at *(Auto-generated data: date-time stamp)*
    - type: datetime
    - not null
    - default is the date and time of the registration

#### AccessTokens table
The AccessTokens table contains data of logged in users.
The data is auto generated, users cannot modify it. Once a users is logged in, a token will be generated which will be re-called every time when the users performs and action: add a product *(requires admin access level)*, registers an item, checks on an item, or logs out.


##### Columns:
- id *(Auto-generated unique identifier)*
    - type: integer
    - not null
    - auto increment
    - primary key
- user_id 
    - foreign key constrain *(reference: Users table id column)*
    - type: integer
- token *(Auto generated data)*
    - type: varchar(255)
    - not null
- birth *(Auto generated data, the date and time of logging in -> generating the token itself)*
    - type: datetime
    - not null
    - default is the date and time of the registration

### Database Relationships

- Products table - Registrations table: 1 to 1 relationship. One product can be registered only once and one registration can contain only one product
- Registrations table - Users table: many to 1 relationship. One user can have many registrations, but a registration can belong only to one user.
- Users table - AccessTokens table: 1 to many relationship. One user can have many tokens, but a token can belong to one user.

## PHP logic

## Classes

### DBConnect class
The DBConnect class is responsible for creating and managing the databse connection. The implemented Singleton pattern ensures that only one instance of the this class can exist at any time, which avoids opening multiple databse connections and provides consistent access to the database.

**The constructor** is set to *private*, ensuring that the class cannot be initiated from outside,


**Singleton pattern:** only one database connection throughout the application. No new connection required when a different action is being performed by the user.



**getInstance() method:** checks whether an instance already exists. If not, it creates a new DBConnect object, if it exists, it returns the existing one.



**getConnection() method:** returns the PDO connection stored in the class.The rest of the classes use this method to connect to the database and perform SQL queries.


### Product class
The **Product class** represents the products offered by Kahuna INC. The class is set responsible for creating product objects, converting them to JSON and save or retrieve product data. As the database auto-generates the *id*, the product objects require the *admin* to provide only *serial*, *name* adn warrantyLength of each products whenn added to the database.

**Properties:**
- id - Auto-generated identifier from the database. Default is 0 for new items
- serial - Unique serial number of the products
- name - product name
- warrantyLength - warranty duration in years


#### Methods implemented in Product class:

- **load()**: Returns all products available in the system. No authentication required.
- **loadBySerial($serial)**: Returns a single product matching the given serial number. Returns null if not found.
- **save($product)**: Inserts a new product if id is 0. If the id is greater than 0 (the item already exists in the database) a notification will be displayed showing that duplicate product entry is not executable.

### User class
The **User class** represents the users of the platform. The class creates user objects, handles registration, authenticates user logins, and loads user data from the database.

**Properties:**
- id - Auto-generated identifier from the database. Default is 0 for new users
- email - Unique email address, used as username
- password - User password. Stored in hashed form
- accessLevel - *user* or *admin*, default is *user* 
- isHashed - tracks whether the password stored in the object is already hashed

#### Mehtods implemented in User class:

- **JsonSerialize():** returns an *array* containing the *id*, *email* and *accessLevel* of a user Passwords are excluded for security reasons
- **save():** handles the creation of new user accounts. If an existing user tries to sign up again, the same notification will be shown as for duplicate product entry.
- **authenticate():** verifies login credentials
    - finds *user* by email
    - if found, compers the provided password with the stored hashed password
    - if successful, it returns a *new User* object
    - On failure it returns *null*
Authentication is required for adding products, registering products, viewing registered product, and logging out

- **loadUser():** retrieves a *user* based on theirdatabase id. It's purpose is to retrieve the user's details using their id. Calling this method in the product endpoint we are able to verify whether a user has *admin* access level.
### AccessToken class

The **AccessToken class** manages authentication tokens for logged-in users. Each time a user logs in, a new token is generated and stored in the database *(AccessTokens table)*. Tokens are required for all authenticated endpoints *(adding products (admin only), registering products, viewing registered products and logging out)*. 

Tokens automatically expire after a given period of time, in this case it is set for 1 hour (3600 seconds).

**Properties:**

- userId -ID of the user to whom the token belongs. In the database table *AccessTokens* this field is a Foreign Key constrain, referring to the *id* field of the Users table.
- token - unique, randomly generated string used for authentication

**Constants**
- MAX_AGE - token lifetime in seconds (3600 in this project)


#### Methods implemented in AccessToken class:

- jsonSerialize(): Returns an array containing only the token. This allows the token to be safely returned in API responses without exposing internal details. 
- save(): Saves a new token in the AccessTokens table in the database.
    - Inserts the *userId* and *token*
    - Returns the saved AccessToken
- verify(): Validates whether the token is still active. Required parameter is the **AccessToken**. The method checks if the token exists in the database, compares its *birth* timestamp with the current time- if the token age is less than the MAX_AGE (1 hour), the token is considered as valid. 
- delete(): This method destroys the token when the user logs out.

**Token lifecycle:**
- User logs in -> new token generated
- Token saved in the database with timestamp *(birth)*
- User performs actions -> token is verified on each request
- Token expires in 1 hour -> user must log in again
- User logs out

### Registration class

The **Registration class** manages the registration of purchased products. All user levels *(admin, user)* are enabled to register their items. Upon registration, a timestamp is inserted in the *registered_at* column on Registrations table in the database. This timestamp is the starting point of the warranty defined in the Products table. 

#### Methods implemented in Registrations class:

- save(): Saves
    - userId
    - productId
    - serial
into the *Registrations* table. Note that registered_at (timestamp of the registration) is auto-generated in the database.

These two methods calculate and return the remaining warranty alongside the product details: getByUser(), getBySerial()
- getByUser(): Retrieves all products registered by a user (user needs to be logged in). Requires one parameter: the id of the user
- getBySerial(): Retrieves a specific registered product for the logged in user. Required parameter is the serial number of the product.



- calculateWarrantyRemaining(): Calculates the remaining warranty of a registered product. Required parameters are **registeredAt** *(auto-generated in database)* and **warrantyLength** *(stored in Products table- provided by Kahuna INC)*

Remaining warranty is calculated by using 
- warranty length (defined in *Products* table) in years
- sum of current date (timestamp, registered_at) and warranty length
- current date (timestamp) 

```
 public static function calculateWarrantyRemaining(string $registeredAt, int $warrantyLength): int
        {
            // Add years of warranty to the timestamp
            $expiry =  date('Y-m-d',/*-> the output format of the expiry date */ strtotime("$registeredAt +$warrantyLength years")); /*->
            adds the length of warranty in years to the date of registration */

            /* Calculate remaining days floor will round down to the nearest integer. 
            86400 seconds in a day, hence dividing the remaining time with that number (86400) 
            gives as the remaining time to warranty expiration in days.
            */
            $remainingDays = floor((strtotime($expiry) - time()) / 86400);

            // Prevent returning negative values -> expired warranty will show 0 days to expiring (it's already gone)
            return max(0, $remainingDays);
        }
```
The function returns the remaining days of warranty

## API endpoints

For testing in Postman an environment is set up. See the Postman collections and environment in the support folder, Postman_files subfolder.

### Importing into Postman
1. Open Postman
2. Click **Import**
3. Select the collection JSON file
4. Repeat for the environment JSON file
5. Select the environment

After selected the environment:

1. **Sign up** an admin account ('/signup') with 'accessLevel: admin'
2. **Sign up** a client account ('/signup') without specifying 'accessLevel'
3. **Login** as admin - '{{user}}' and '{{token}}' will be set automatically
4. **Add products** ('/product') using the admin account
5. **Logout** as admin ('/logut')
6. **Login** as client ('/login')
7. **Register** a product ('/registration') using the product serial from step 4, or the list provided in the project description
8. **View all registrations** ('/registration')
9. **View specific registration** ('/registration/{serial}')
10. **Logout** as client ('/logout')


### API Test
Returns a welcome message to the user: 'Welcome to Kahuna API!' with status code 200

Postman URL: {{base_uri}}/

### 404 Test
Returns a 'Not found' notification with status code 404

Postman URL: {{base_uri}}/pastizzi

### prodcuct endpoint
This endpoint handles the product related requests

#### Retrieve all products

Request Method: GET  
Postman URL: {{base_uri}}/product  
Access level: all  
Authentication: not required

Refers to the load() method initialized in Product class. Returns the object of newly added product with status code 200 *ok*.

#### Add product

Request Method: POST  
Postman URL: {{base_uri}}/product  
Access Level: admin  
Authentication: required

Product attributes can be set in Postman -> Body -> add values to each of they keys:  
    - serial *(Serial number, unique to for each product)*  
    - name *(Product name)*  
    - warrantyLength *(Greater than 0, integer. Length of warranty in years)*
All fields are required.

Users with access level **admin** are enabled to add products to Kahunas portfolio. 

Upon adding a new product the request returns the object of newly added product with status code 201 *created*

In the event of adding a product with existing serial the item won't be added and the request returns status code 500 *Internal Server Error* with error message:
```
{
    "error": "SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '444' for key 'unique_serial'"
}
```
### signup endpoint
Handles the registration of new users. 

Request Method: POST  
Postman URL: {{base_uri}}/signup  
Access Level: all  
Authentication: not required

Fields:
email: a unique user email - required  
password: password set by user - required  
access level: Can be *client* or *admin*. - not required. If left empty, it is defaulted to 'client'

Returns the user object and status code 201 *Created*

### login endpoint
Handles the log in process for registered users.

Request Method: POST  
Postman URL: {{base_uri}}/login  
Access Level: all  
Authentication: not required

Fields: email, password

Values to be entered in Body -> form-data

Upon logging in a token will be generated for each user and stored in the database. The tokens' lifespan is 1 hour (3600s).

Successful login returns the auto-generated userID and token with status code 200 *ok*.


### logout endpoint
Handles to process of logging out

Request Method: POST
Postman URL: {{base_uri}}/logout
Access Level: all
Authentication: required -> only logged in users can log out

Fields
non-required, however, token will be checked. If valid, it will be destroyed

Returns a *We are sorry to see you go* and status 200 *ok*.

Token will be destroyed.

### registration endpoint
Handles the product registration

Request Method: POST  
Postman URL: {{base_uri}}/registration  
Access Level: all  
Authentication: required

Fields
serial - required: the serial number of the product

Looks up the product by serial number using Product::loadBySerial(), then saves the registration using Registration::save().

From Product class it calls the loadBySerial() method to obtain the serial number. If non-existing serial number is entered, the endpoint returns *Product not found* message with status code 404 *Not found*.

Upon successful registration it returns the product object with status code 200 *ok*.

#### Retrieve all registrations
Request Method: GET
Postman URL: {{base_url}}/registration  
Authentication: required

Returns all registered products for the logged in user, including remaining warranty for each item- with status code 200 *ok*

#### Retrieve registration by serial
Request Method: GET  
Postman URL: {{base_url}}/registration/{serial}  
Authentication: required


Returns a specific registered product by serial number, including remaining warranty- with status code 200 *ok*










