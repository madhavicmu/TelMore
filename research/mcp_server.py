# Optional local stdio server; never deployed in the public container.
import os
from mcp.server.fastmcp import FastMCP
from client import generate
mcp=FastMCP('TelMore')
@mcp.tool()
def morphology(mode: str, word: str, noun_class: str = '') -> dict:
    """Generate Telugu morphology; Roman forms are primary, annotations experimental."""
    return generate(os.environ['TELMORE_URL'],mode,word,noun_class or None)
if __name__=='__main__': mcp.run(transport='stdio')
