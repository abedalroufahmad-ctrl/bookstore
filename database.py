import sqlite3
import logging

# Set up logging configuration
logging.basicConfig(level=logging.INFO, format='%(asctime)s - %(levelname)s - %(message)s')

def create_table():
    try:
        conn = sqlite3.connect('bookstore.db')
        c = conn.cursor()
        c.execute('''CREATE TABLE books (id INTEGER PRIMARY KEY, title TEXT, author TEXT)''')
        c.execute('''CREATE TABLE customers (id INTEGER PRIMARY KEY, name TEXT, email TEXT)''')
        c.execute('''CREATE TABLE orders (id INTEGER PRIMARY KEY, customer_id INTEGER, book_id INTEGER, quantity INTEGER)''')
        conn.commit()
        conn.close()
        logging.info('Database created successfully!')
    except sqlite3.Error as e:
        logging.error(f'Database creation failed: {e}')
    except Exception as e:
        logging.error(f'An error occurred: {e}')

def main():
    create_table()

if __name__ == "__main__":
    main()