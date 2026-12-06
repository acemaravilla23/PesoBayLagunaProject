from flask import Blueprint

bp = Blueprint("detector", __name__)

from . import routes
